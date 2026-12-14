Buatkan Script Untuk File Berikut :
1. `_API\Reference\Region\Province\CreateProvince.php`
- Berfungsi untuk menambah (insert) data pada tabel `region_province`
- Method : POST
- Body : 
```
{
    "name": "Aceh",
    "bps": "11"
}
```
- Header : 
  - token
  - account_token
- Params : `None`
- Validasi :
  - Validasi Metode Hanya Boleh POST
  - Validasi token
  - Validasi account_token
  - Validasi `name` tidak boleh kosong
  - Validasi `name` tidak boleh duplikat
  - Validasi `name` tidak lebih dari 50 karakter
  - Validasi `bps` tidak boleh kosong
  - Validasi `bps` tidak lebih dari 11 karakter
  - Validasi `bps` tidak boleh duplikat
2. `_API\Reference\Region\Province\UpdateProvince.php`
- Berfungsi untuk memperbaharui (update) data pada tabel `region_province`
- Method : PUT
- Body : 
```
{
    "name": "Aceh",
    "bps": "11"
}
```
- Header : 
  - token
  - account_token
- Params : `provinceId`
- Validasi :
  - Validasi Metode Hanya Boleh PUT
  - Validasi token
  - Validasi account_token
  - Validasi `name` tidak boleh kosong
  - Validasi `name` tidak boleh duplikat
  - Validasi `name` tidak lebih dari 50 karakter
  - Validasi `bps` tidak boleh kosong
  - Validasi `bps` tidak lebih dari 11 karakter
  - Validasi `bps` tidak boleh duplikat

3. `_API\Reference\Region\Province\DeleteProvince.php`
- Berfungsi untuk menghapus (delete) data pada tabel `region_province`
- Method : DELETE
- Body : None
- Header : 
  - token
  - account_token
- Params : `provinceId`
- Validasi :
  - Validasi Metode Hanya Boleh DELETE
  - Validasi token
  - Validasi account_token