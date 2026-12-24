# RepairStub

RepairStub, telefon, bilgisayar ve beyaz eşya tamir eden dükkânlar için kendi sunucunuzda çalışan bir iş takip uygulamasıdır. Cihazı teslim alır, karekodlu fişi basarsınız; müşteri o fişle işin ne durumda olduğunu görür, fiyatı onaylar ya da reddeder.

[English](README.md)

Laravel ve SQLite ile yazıldı. Sayfalar sunucuda hazırlanır; JavaScript ve derleme adımı yoktur. Arayüz Türkçe ve İngilizce.

![İş panosu: açık işler aşamalarına göre sütunlarda](docs/screenshots/board.png)

| | |
|---|---|
| ![Bir işin durumu, müşterisi, fiyatı ve geçmişi](docs/screenshots/job.png) | ![Müşterinin telefonda gördüğü Türkçe takip sayfası](docs/screenshots/track-phone-tr.png) |
| ![Müşteri ve dükkân nüshalı, karekodlu fiş](docs/screenshots/receipt.png) | ![Takip sayfasının telefondaki İngilizce hali](docs/screenshots/track-phone.png) |

## Neler yapar

- Açık işler aşama aşama tek panoda; geciken işler ve teslim alınmayı bekleyen cihazlar göze çarpar.
- Tek arama kutusu: iş numarası, takip kodu, müşteri adı, telefon, marka, model, seri numarası.
- Müşteriler, cihazları ve her cihazın tamir geçmişi.
- Parça ve işçilik satırları, cihaz fotoğrafları, dükkâna özel ve müşteriye görünen notlar.
- A4 ya da 80 mm kâğıda fiş: müşteri nüshası, dükkân nüshası ve karekod.
- Müşteri için takip sayfası ve fiyat onayı.
- İşin durumuna göre hazır mesajla WhatsApp'ı açan düğme. Gönder'e siz basarsınız.
- Dükkân sahibi ve teknisyen hesapları.
- Panel, takip sayfası ve fiş Türkçe ve İngilizce.

## Denemek için

PHP 8.3 veya üstü ve Composer gerekir. PHP eklentileri: `gd` (JPEG, PNG ve WebP desteğiyle), `exif`, `mbstring`, `pdo_sqlite` ve Laravel'in istediği diğerleri.

```bash
git clone https://github.com/enezmeric/repairstub.git
cd repairstub
composer setup
php artisan serve --port=8102
```

`composer setup` en sonda adresi, kullanıcı adını (`admin`) ve rastgele bir şifreyi yazar. <http://localhost:8102/admin/login> adresini açıp bunlarla girin. Şifre yalnız o bir kez gösterilir; kaybederseniz `php artisan app:admin` ile kendi hesabınızı açın. Kurulum ayrıca içinde uydurma müşteriler ve işler olan bir örnek dükkân yükler.

Bu deneme hesabı yalnız `APP_ENV=local` iken, `APP_URL` yerel bir adresken ve istek uygulamanın çalıştığı bilgisayardan, yönlendirme başlığı olmadan geldiğinde kabul edilir. O bilgisayardaki, böyle bir başlık eklemeyen bir vekil ya da port yönlendirme uygulamaya aynı görünür; başkaları erişebilmeden önce **Hesabım** sayfasından ya da `php artisan app:admin` ile kendi e-posta ve şifrenizi belirleyin.

### Örnek veri olmadan kurulum

```bash
composer install
cp .env.example .env
php artisan app:install --no-demo
```

İlk hesabın soru sorulmadan açılmasını isterseniz kurulumdan önce `.env` içine `ADMIN_EMAIL` ve `ADMIN_PASSWORD` (en az 10 karakter) yazın, sonra bu satırları silin. Örnek veriyi temizleyen bir komut yoktur; gerçek dükkânı boş veritabanına kurun.

## Bir işin yolculuğu

1. **Yeni iş**: müşteriyi ve cihazı bulun ya da ekleyin; arızayı, aksesuarları, ekran kilidi şifresini, söz verilen günü ve fotoğrafları girin.
2. **Fişi basın.** Bir nüsha müşteride kalır, öteki cihazın yanında durur.
3. Müşteri karekodu okutur ya da takip sayfasına kodu yazar.
4. Çalıştıkça işin durumunu değiştirin. WhatsApp düğmesi o durumun mesajını hazır getirir.
5. Fiyatı girip **müşteriye sorun**. İş onay beklemeye geçer; onay gelirse onarıma, ret gelirse incelemeye döner. Fiyatı ya da müşteriye sorulurken parça ve işçilik satırlarını değiştirirseniz, sayfanın eski haline verilen cevap geçmez. Fiyat değiştiği sırada açık kalmış bir düzenleme formu hiçbir şey kaydetmez ve bunu söyler.
6. Önce "teslime hazır", sonra "teslim edildi". Kilit şifresi silinir; takip kodu, seçtiğiniz gün sayısı (varsayılan 90) dolunca çalışmaz.

Uygulama kendiliğinden hiçbir şey göndermez; müşterinin cevabını panoda görürsünüz.

## Panelden neleri değiştirebilirsiniz

Dükkân sahibi, koda dokunmadan:

- **Dükkân**: ad, telefon, adres, yeni işlerin para birimi (TRY, USD, EUR, GBP; iş açıldığı para biriminde kalır), WhatsApp için ülke kodu, takip kodunun geçerlilik süresi.
- **Görünüm**: logo ve ana renk.
- **Fiş**: kâğıt boyu, üst yazı, alt yazı, şartlar.
- **Diller**: hangileri açık, ziyaretçi hangisiyle karşılansın.
- **Metinler**: takip sayfasının başlığı ve açıklamaları.
- **Durumlar**: adlar, renkler, sıra, müşterinin okuduğu metin ve WhatsApp mesajı (`{customer}`, `{device}`, `{code}`, `{link}`, `{price}`, `{shop}`). Her durum sekiz sabit aşamadan birine bağlıdır.
- **Kullanıcılar**: sahip ve teknisyen. Ayarlar, durumlar, kullanıcılar ile iş, müşteri ve cihaz silme yalnız sahibe açıktır.

## Gizlilik ve güvenlik

- Takip sayfasında işin kendisi görünür: cihazın markası ve modeli, durum, fiyat, beklenen gün, müşteriye yazılan not ve geçmiş. Müşterinin adı ve telefonu, seri numarası, kilit şifresi, dükkân içi notlar, fotoğraflar ve teknisyen görünmez.
- Kodu bilen herkes bu sayfayı açabilir ve fiyat sorusunu cevaplayabilir. Fişi emanet makbuzu gibi düşünün; müşteriye görünen notlara özel bilgi yazmayın.
- Kodlar rastgele ve 10 karakterdir. 10 dakikada 60 yanlış koddan sonra o IP adresi (IPv6'da /64 ağı) süre bitene kadar, doğru kodla bile, geri çevrilir; her yerden yanlış kod yağarken bu sayı 20'ye iner. Aynı adresi paylaşanlar bu sayacı da paylaşır.
- Kilit şifresi şifrelenmiş saklanır, fişe basılmaz, forma geri yazılmaz, iş teslim edilince ya da iptal olunca silinir. Oturum verisi de şifrelidir.
- Cihaz fotoğrafları yeniden JPEG olarak kaydedilir (konum gibi EXIF bilgileri silinir), web'e açık klasörün dışında durur ve yalnız giriş yapmış kullanıcılara gösterilir. Logo da yeniden kodlanır.
- İçerik güvenlik politikası (CSP) sayfaları kendi dosyalarıyla sınırlar. Yazı tipleri uygulamadan gelir; analiz aracı ya da başka bir üçüncü taraf isteği yoktur. WhatsApp düğmesine basınca müşterinin numarası ve mesajla `wa.me` açılır.
- Giriş denemeleri sınırlıdır. Şifre değişince o kişinin öteki cihazlardaki oturumu kapanır (varsayılan `SESSION_DRIVER=database` ile).

## Canlıya alma

`.env` içinde:

```ini
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tamir.example.com
SESSION_SECURE_COOKIE=true
# Önde ters vekil ya da tünel varsa onun adresi:
TRUSTED_PROXIES=127.0.0.1
APP_TIMEZONE=Europe/Istanbul
```

```bash
composer install --no-dev --optimize-autoloader
php artisan app:install --no-demo
```

- **HTTPS** kullanın. Giriş bilgileri ve takip kodları bağlantı üzerinden gider.
- **Belge kökü** `public/` klasörü olmalı, proje klasörü asla.
- **Yazma izni**: web sunucusu kullanıcısı `storage/`, `bootstrap/cache/` ve `database/` klasörlerine yazabilmeli (SQLite veritabanı dosyasının yanına da yazar).
- **Ters vekil** varsa `TRUSTED_PROXIES` şart. Ayarlanmazsa bütün ziyaretçiler vekilin adresiyle görünür; birinin yanlış kod denemeleri herkesin geri çevrilmesine yol açabilir, HTTPS de algılanmayabilir. Panel bunu fark edince sahibi uyarır.
- **Yükleme sınırı**: PHP'nin 2 MB'lık varsayılanı telefon fotoğraflarına yetmez. `upload_max_filesize = 8M` ve `post_max_size = 70M` yapın (PHP-FPM `public/.user.ini` dosyasını okur), nginx'te `client_max_body_size 70m;` ekleyin.
- **Fişteki adres**: `APP_ENV=production` iken karekod ve WhatsApp bağlantısı `APP_URL`'den kurulur; oraya dışarıya açık adresinizi yazın. Yerel kopyada paneli açtığınız adres kullanılır.
- **Cron** (önerilir): günde bir kez süresi dolmuş oturum ve önbellek satırlarını siler. Kuyruk işçisi gerekmez.

```cron
* * * * * cd /var/www/repairstub && php artisan schedule:run >> /dev/null 2>&1
```

nginx için sade bir örnek (sertifika satırlarını siz ekleyin):

```nginx
server {
    listen 443 ssl;
    server_name tamir.example.com;
    root /var/www/repairstub/public;
    index index.php;
    client_max_body_size 70m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ ^/index\.php(/|$) {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
}
```

### Yedek

Şunların hepsini birlikte yedekleyin:

- `database/database.sqlite` (uygulama çalışırken `sqlite3 database/database.sqlite ".backup yedek.sqlite"` ile kopyalayın)
- `storage/app/private/` (cihaz fotoğrafları)
- `storage/app/public/` (logo)
- `.env`, özellikle `APP_KEY`: kaybolursa kayıtlı kilit şifreleri okunamaz, yeniden girilmeleri gerekir

## Güncelleme

Önce yedek alın.

```bash
php artisan down
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan up
```

## Yeni dil ekleme

Biraz kod gerekir:

1. `config/shop.php` içindeki `locales` listesine dili, adını ve takip sayfasının adres parçasını ekleyin.
2. `lang/en/` klasörünü `lang/xx/` olarak kopyalayıp `admin.php` ve `public.php` dosyalarını çevirin; `auth.php` ve `validation.php` ekleyin (`lang/tr/` örnektir).
3. Bütün `admin.php` dosyalarında `settings` altına `language_xx` etiketi ekleyin.
4. Yeni kurulumlar için `database/statuses.php` içine metinleri ekleyin. Çalışan dükkânda Durumlar sayfasından doldurun.
5. Türkçe dışındaki her dilde sayılar ve tutarlar İngilizce biçimde yazılır; farklıysa `app/Support/Money.php` dosyasına bakın.

## Bilinen sınırlar

- Ücretli SMS ya da WhatsApp API'si yok; e-posta ve anlık bildirim de yok.
- Fatura, muhasebe, ödeme ve stok takibi yok.
- Bir kurulum tek dükkân içindir.
- HEIC fotoğraf kabul edilmez; JPEG, PNG ya da WebP (iş başına en çok 8 adet, her biri en çok 8 MB ve 25 megapiksel).
- E-postayla şifre sıfırlama yok: sahip yeni şifre verir ya da `php artisan app:admin` çalıştırılır.
- İçe ve dışa aktarma ekranı yok.
- `database` dışında bir oturum sürücüsüyle, şifre değişince öteki cihazlardaki oturumlar kapanmaz.
- Yalnız SQLite ile geliştirildi ve test edildi.
- Fiş yazdırma ve karekod okutma henüz gerçek bir yazıcı ve telefonla denenmedi.

## Katkı

[CONTRIBUTING.md](CONTRIBUTING.md) dosyasına bakın. Yapay zekâ kodlama ajanları [AGENTS.md](AGENTS.md) dosyasını okusun. Güvenlik açığı bildirmek için [SECURITY.md](SECURITY.md).

## Lisans

[MIT](LICENSE). Uygulamayla gelen Archivo ve Spline Sans Mono yazı tipleri SIL Open Font License ile dağıtılır; `public/fonts/` klasörüne bakın.
