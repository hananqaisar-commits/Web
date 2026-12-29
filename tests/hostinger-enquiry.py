"""Exercise the PHP endpoint with a local SMTP stand-in. No network mail is sent."""
import json
from email import message_from_bytes
import shutil
import socket
import subprocess
from http.client import HTTPConnection
from pathlib import Path
from tempfile import TemporaryDirectory

with TemporaryDirectory() as tmp:
    root = Path(tmp)
    api = root / "public_html/api"
    api.mkdir(parents=True)
    shutil.copyfile("deploy/hostinger-enquiry.php", api / "enquiry.php")
    (api / "enquiry-settings.php").write_text("""<?php return [
        'origin' => 'https://axxistravel.co.uk',
        'info' => 'info@example.invalid',
        'support' => 'support@example.invalid',
    ];""")
    private = root / ".axxis-mail"
    with socket.socket() as sock:
        sock.bind(("127.0.0.1", 0))
        port = sock.getsockname()[1]
    capture = root / "message.eml"
    sendmail = root / "sendmail"
    sendmail.write_text(f'#!/bin/sh\ncat > "{capture}"\ntest ! -e "{root}/fail"\n')
    sendmail.chmod(0o700)
    server = subprocess.Popen(["php", "-d", f"sendmail_path={sendmail}", "-S", f"127.0.0.1:{port}", "-t", str(api.parent)],
                              stdout=subprocess.DEVNULL, stderr=subprocess.PIPE)

    def request(data=None, *, method="POST", origin="https://axxistravel.co.uk", host="axxistravel.co.uk"):
        connection = HTTPConnection("127.0.0.1", port, timeout=5)
        try:
            connection.request(method, "/api/enquiry.php", None if data is None else json.dumps(data),
                               {"Host": host, "Origin": origin, "Content-Type": "application/json"})
            response = connection.getresponse()
            assert response.getheader("Cache-Control") == "no-store"
            return response.status, json.loads(response.read())["status"] == "accepted"
        finally:
            connection.close()

    message = {"topic": "Contact Us", "name": "Test Traveller", "email": "traveller@example.invalid",
               "message": "Test question", "consent": "1"}
    try:
        subprocess.run(["curl", "--silent", "--retry", "4", "--retry-connrefused", "--retry-delay", "1",
                        "--output", "/dev/null", f"http://127.0.0.1:{port}/api/enquiry.php"], check=True)
        assert request(message, host="axxistravel.com") == (403, False)
        assert request(message, origin="https://axxistravel.com") == (403, False)
        assert request({}, host="axxistravel.com", origin="https://axxistravel.com") == (403, False)
        assert request(method="GET") == (405, False)
        assert request(message, origin="https://example.invalid") == (403, False)
        settings = api / 'enquiry-settings.php'
        original = settings.read_text()
        settings.write_text(original.replace("https://axxistravel.co.uk", "https://axxistravel.com"))
        assert request({}, host="axxistravel.com", origin="https://axxistravel.com") == (422, False)
        assert request(message, host="axxistravel.com") == (403, False)
        settings.write_text(original)
        assert request({**message, "consent": "0"}) == (422, False)
        assert request({**message, "to": "other@example.invalid"}) == (422, False)
        assert request({**message, "company_website": "spam"}) == (422, False)
        assert request({**message, "message": "x" * 16500}) == (413, False)
        assert request({**message, "email": "bad@example.invalid\r\nBcc: x@example.invalid"}) == (422, False)
        assert request({**message, "message": "Umrah – £800"}) == (202, True)
        email = message_from_bytes(capture.read_bytes())
        assert email["To"] == "info@example.invalid" and email["Reply-To"] == message["email"]
        assert "Umrah – £800" in email.get_payload(decode=True).decode()
        assert request({**message, "topic": "Booking Support"}) == (202, True)
        assert message_from_bytes(capture.read_bytes())["To"] == "support@example.invalid"
        (root / "fail").touch()
        assert request(message) == (502, False)
        (private / "deliveries.json").unlink()
        (private / "vendor").mkdir(parents=True)
        (private / "smtp-password").write_text("local-test-fixture")
        (private / "vendor/autoload.php").write_text("""<?php
        namespace PHPMailer\\PHPMailer;
        #[\\AllowDynamicProperties]
        class PHPMailer {
            const ENCRYPTION_SMTPS = 'ssl';
            const CHARSET_UTF8 = 'UTF-8';
            function isSMTP() {}
            function setFrom($address, $name) { $this->from = $address; }
            function addAddress($address) { $this->to = $address; }
            function addReplyTo($address) { $this->reply = $address; }
            function send() {
                if ($this->reply === 'fail@example.invalid') return false;
                file_put_contents(__DIR__.'/../sent.jsonl', json_encode([
                    $this->from, $this->to, $this->reply, $this->Subject, $this->Body,
                ])."\\n", FILE_APPEND);
                return true;
            }
        }
        """)
        assert request(message) == (202, True)
        assert request({**message, "topic": "Booking Support"}) == (202, True)
        quote = {**message, "topic": "Airport Quote", "airport": "Manchester", "phone": "01234567890",
                 "month": "October", "days": "7", "persons": "3", "message": ""}
        assert request(quote) == (202, True)
        assert request({**message, "email": "fail@example.invalid"}) == (502, False)
        assert request(message) == (202, True)
        assert request(message) == (202, True)
        flight = dict(message, topic="Flights", trip="Multi-city", airport="London", destination="Lahore",
                      phone="01234567890", adults="1", children="1", infants="0", cabin="Premium Economy",
                      date="2099-01-01", airport2="Lahore", destination2="Dubai", date2="2099-01-02")
        for extra in [dict(date2="2098-01-01"), dict(destination="london"), dict(cabin="Coach"),
                      dict(phone=""), dict(phone="......"), dict(adults="0"), dict(trip="One-way")]:
            assert request(dict(flight, **extra)) == (422, False)
        assert request(flight) == (202, True)
        assert request(dict(message, name="Last request")) == (202, True)
        assert request(dict(message, name="Rate limited")) == (429, False)
        sent = [json.loads(line) for line in (private / "sent.jsonl").read_text().splitlines()]
        assert len(sent) == 5
        assert "Lahore → Dubai" in sent[3][4]
        assert [entry[1] for entry in sent[:3]] == [
            "info@example.invalid", "support@example.invalid", "info@example.invalid",
        ]
        assert sent[0][:3] == ["info@example.invalid", "info@example.invalid", "traveller@example.invalid"]
        assert "From: Manchester" in sent[2][4]
        assert "Test question" not in (private / "deliveries.json").read_text()
    finally:
        server.terminate()
        if server.wait(timeout=5) not in (0, -15):
            print(server.stderr.read().decode())

print("Verified info and support routing, native mail, SMTP failure, request validation and rate limits. No email sent.")
