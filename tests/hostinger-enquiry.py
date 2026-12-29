"""Exercise the Hostinger endpoint and signed callbacks without any outbound network access."""
import hashlib
import hmac
import json
import socket
import subprocess
from http.client import HTTPConnection
from pathlib import Path
from tempfile import TemporaryDirectory

with TemporaryDirectory() as tmp:
    root = Path(tmp)
    api = root / "public_html/api"
    api.mkdir(parents=True)
    private = root / ".axxis-whatsapp"
    private.mkdir()
    script = Path("deploy/hostinger-enquiry.php").read_text()
    # Replace only the transport. The real HTTP endpoint, validation and state machine run unchanged.
    start = script.index("function sendTemplate(")
    end = script.index("$settings = require", start)
    (api / "enquiry.php").write_text(script[:start] + """function sendTemplate(array $config, array $payload): ?string {
        $file = dirname(__DIR__,2).'/capture';
        file_put_contents($file, json_encode($payload)."\\n", FILE_APPEND);
        if (file_exists(dirname(__DIR__,2).'/reject')) return null;
        return 'wamid.'.count(file($file));
    }
    """ + script[end:])
    (api / "enquiry-settings.php").write_text("""<?php return [
        'origin'=>'https://axxistravel.com', 'recipient'=>'447700900123'
    ];""")
    config = dict(phone_id="123456", access_token="fixture", app_secret="fixture", verify_token="fixture",
                  template="website_enquiry", language="en_GB", version="v27.0")
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        port = sock.getsockname()[1]
    server = subprocess.Popen(["php", "-d", "disable_functions=curl_init", "-S", f"127.0.0.1:{port}", "-t", str(api.parent)],
                              stdout=subprocess.DEVNULL, stderr=subprocess.PIPE)

    def request(data=None, *, path="", origin="https://axxistravel.com", signed=False):
        connection = HTTPConnection("127.0.0.1", port, timeout=5)
        try:
            body = None if data is None else json.dumps(data).encode()
            headers = {"Origin": origin, "Content-Type": "application/json"}
            if signed:
                headers["X-Hub-Signature-256"] = "sha256=" + hmac.new(b"fixture", body, hashlib.sha256).hexdigest()
            connection.request("GET" if body is None else "POST", "/api/enquiry.php" + path, body, headers)
            response = connection.getresponse()
            assert response.getheader("Cache-Control") == "no-store"
            raw = response.read()
            return response.status, json.loads(raw)
        finally:
            connection.close()

    def event(state, number="447700900123", mid="wamid.1", signed=True):
        value = {"metadata":{"phone_number_id":"123456"}, "statuses":[{"recipient_id":number, "id":mid, "status":state}]}
        body = {"object":"whatsapp_business_account", "entry":[{"changes":[{"value":value}]}]}
        return request(body, path="?webhook=1", origin="", signed=signed)[0]

    message = dict(topic="Contact Us", name="Test Traveller", email="test@example.invalid", message="Room & dates", consent="1")
    flight = dict(message, topic="Flights", trip="Return", airport="London", destination="Lahore", phone="01234567890",
                  adults="1", children="1", infants="0", cabin="Premium Economy", date="2099-01-01", returnDate="2099-01-05")
    try:
        subprocess.run(["curl", "--silent", "--retry", "4", "--retry-connrefused", "--retry-delay", "1",
                        "--output", "/dev/null", f"http://127.0.0.1:{port}/api/enquiry.php"], check=True)
        assert request()[0] == 405
        assert request(message, origin="https://example.invalid")[0] == 403
        for extra in [dict(consent="0"), dict(to="447700900123"), dict(company_website="spam"), dict(name=" ")]:
            assert request(dict(message, **extra))[0] == 422
        assert request(dict(message, message="x"*16500))[0] == 413
        assert request(message)[0] == 503
        assert not (root / "capture").exists()
        (private / "config.json").write_text(json.dumps(config))
        verify = "?webhook=1&hub.mode=subscribe&hub.challenge=123&hub.verify_token="
        assert request(path=verify+"wrong")[0] == 403
        assert request(path=verify+"fixture") == (200, 123)
        status, pending = request(message)
        assert status == 202 and pending["status"] == "pending"
        ticket = {"receipt": pending["receipt"]}
        assert request(message) == (202, pending)
        assert event("delivered", signed=False) == 403
        assert event("sent") == event("delivered", number="000") == event("read", mid="wamid.999") == 200
        assert request(ticket) == (202, pending)
        assert event("delivered") == event("sent") == 200
        assert request(ticket) == request(message) == (200, {"status":"delivered"})
        assert request({"receipt":"0"*64})[0] == 410
        assert len((root/"capture").read_text().splitlines()) == 1
        for extra in [dict(returnDate=""),dict(returnDate="2098-01-01"),dict(destination="london"),
                      dict(trip="One-way"),dict(cabin="Coach"),dict(phone=""),dict(phone="......"),dict(adults="0")]:
            assert request(dict(flight, **extra))[0] == 422
        assert request(flight)[0] == 202
        del flight["returnDate"]
        flight["trip"] = "One-way"
        failed = request(flight)[1]
        assert event("failed", mid="wamid.3") == 200
        assert request({"receipt":failed["receipt"]})[0] == 502
        flight["trip"] = "Multi-city"
        assert request(flight)[0] == 422
        multi = dict(flight, airport2="Lahore", destination2="Dubai", date2="2099-01-02")
        assert request(multi)[0] == 202
        assert request(dict(multi, date2="2098-12-31"))[0] == 422
        assert request(dict(message, topic="Airport Quote", airport="Manchester", month="July", days="10",
                            persons="4", phone="01234567890"))[0] == 202
        (root/"reject").touch()
        assert request(dict(message, topic="Booking Support"))[0] == 502
        assert request(dict(message, name="Rate limit"))[0] == 429
        records = [json.loads(line) for line in (root/"capture").read_text().splitlines()]
        assert all(r["to"] == "447700900123" and r["type"] == "template" for r in records)
        assert "Lahore → Dubai" in records[3]["template"]["components"][0]["parameters"][4]["text"]
        state = (private/"deliveries.json").read_text()
        for value in ("Traveller", "Room & dates", "127.0.0.1", "example.invalid", "wamid."):
            assert value not in state
    finally:
        server.terminate()
        if server.wait(timeout=5) not in (0, -15):
            print(server.stderr.read().decode())
print("Verified signed delivery, duplicate prevention, flight validation, failures and rate limits without sending messages.")
