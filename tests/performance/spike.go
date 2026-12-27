// Burst test for isolated staging. One real TCP connection per visitor, no remote target option.
package main

import (
	"bufio"
	"fmt"
	"io"
	"net"
	"net/http"
	"os"
	"sort"
	"strconv"
	"sync"
	"time"
)

func main() {
	n, err := strconv.Atoi(os.Args[1])
	if err != nil || n < 1 || n > 10000 {
		panic("use 1 to 10000 clients")
	}
	routes := []string{"/", "/hotels/", "/assets/style.css", "/package/airport-london-3star-7n/", "/about-us/", "/contact-us/", "/umrah-packages/", "/assets/images/makkah-portrait.webp"}
	var ready, done sync.WaitGroup
	ready.Add(n)
	done.Add(n)
	start := make(chan struct{})
	samples := make([]float64, n)
	for i := range samples {
		go func(i int) {
			defer done.Done()
			ready.Done()
			<-start
			before := time.Now()
			conn, e := net.DialTimeout("tcp4", "127.0.0.1:18931", 6*time.Second)
			if e != nil {
				return
			}
			defer conn.Close()
			conn.SetDeadline(before.Add(10 * time.Second))
			fmt.Fprintf(conn, "GET %s HTTP/1.1\r\nHost: localhost\r\nConnection: close\r\n\r\n", routes[i%len(routes)])
			r, e := http.ReadResponse(bufio.NewReader(conn), nil)
			if e != nil {
				return
			}
			defer r.Body.Close()
			size, e := io.Copy(io.Discard, r.Body)
			if e == nil && size > 0 && r.StatusCode == 200 {
				samples[i] = float64(time.Since(before).Microseconds()) / 1000
			}
		}(i)
	}
	ready.Wait()
	begin := time.Now()
	close(start)
	done.Wait()
	sort.Float64s(samples)
	failures := 0
	var sum float64
	for _, ms := range samples {
		if ms == 0 {
			failures++
		}
		sum += ms
	}
	ok := samples[failures:]
	if len(ok) == 0 {
		panic("no successful requests")
	}
	fmt.Printf("clients=%d failures=%d avg=%.2f p50=%.2f p95=%.2f p99=%.2f max=%.2f ms elapsed=%s\n", n, failures, sum/float64(len(ok)), ok[len(ok)/2], ok[len(ok)*95/100], ok[len(ok)*99/100], ok[len(ok)-1], time.Since(begin))
	if float64(failures)/float64(n) >= 0.001 {
		os.Exit(1)
	}
}
