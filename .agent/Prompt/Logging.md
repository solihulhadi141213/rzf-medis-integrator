# Logging
Berfungsi menampilkan log aktivitas API sistem dari file JSON `Logs`

# Gambaran Umum Data Logs
- Pada folder `Logs` terdapat beberapa file JSON dengan format nama tanggal log `dd-mm-YYYY.json` 
- Masing-masing file json menyimpan log harian
- Berikut contoh isi file :
```
{
    "logs": [
        {
            "timestamp": "2026-12-07T11:06:06Z",
            "level": "INFO",
            "event": "api_request",
            "request_id": "REQ-20261207-CD69B7F1",
            "service": "get_token",
            "method": "POST",
            "endpoint": "/RZF-medis-integrator/_API/Token/get_token.php",
            "ip": "::1",
            "status_code": 200,
            "duration_ms": 209,
            "message": "API request processed.",
            "context": []
        },
        {
            "timestamp": "2026-12-07T11:06:19Z",
            "level": "WARNING",
            "event": "api_request",
            "request_id": "REQ-20261207-647212B1",
            "service": "Login",
            "method": "POST",
            "endpoint": "/RZF-medis-integrator/_API/Account/Login.php",
            "ip": "::1",
            "status_code": 401,
            "duration_ms": 200,
            "message": "API request processed.",
            "context": []
        },
        {
            "timestamp": "2026-12-07T11:07:14Z",
            "level": "INFO",
            "event": "api_request",
            "request_id": "REQ-20261207-0D0490F3",
            "service": "Login",
            "method": "POST",
            "endpoint": "/RZF-medis-integrator/_API/Account/Login.php",
            "ip": "::1",
            "status_code": 200,
            "duration_ms": 271,
            "message": "API request processed.",
            "context": []
        }
}

```

# Tampilan
Menampilkan 2 Card yang terdiri dari
- Card 1 : Menampilkan Grafik (type area)
- Card 2 : Menampilkan tabel log hari ini

# Garfik