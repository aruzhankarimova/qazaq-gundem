# Qazaq Gündem

Qazaq Gündem, Kazakistan hakkında Türkçe okuyan öğrencilere ve genel okuyucuya yönelik bir haber ve etkinlik portalıdır. PHP 8.2 ve MySQL 8 ile geliştirilmiştir. Ziyaretçiler güncel haberleri, öne çıkanları ve etkinlik takvimini inceler. Yöneticiler haberleri, menüyü ve etkinlikleri düzenler.
[![Canlı Demo](https://img.shields.io/badge/Canlı-Demo-008080?style=for-the-badge)](https://aruzhankarimova.github.io/qazaq-gundem/)

## Canlı Demo

[Qazaq Gündem'i keşfedin](https://aruzhankarimova.github.io/qazaq-gundem/)

Canlı demo, özel bir Python dışa aktarma aracıyla oluşturulan ve GitHub Actions üzerinden otomatik olarak yayımlanan statik sürümdür. Demoyu incelemek için PHP veya MySQL kurulumu gerekmez.
## Kurulum

1. MySQL 8'i başlatın. **Yeni ve boş bir kurulumda** yetkili MySQL hesabıyla `database/qazaq_gundem.sql` dosyasını içe aktarın. Mevcut çalışan proje veritabanını kullanıyorsanız bu adımı atlayın. Teslim SQL'i 7 kategori, 9 menü öğesi, 14 kaynaklı haber ve 4 Aralık 2026 etkinliği içerir. Etkinlikler tarihleri geçince arşive taşınır.
2. MySQL'de yalnızca bu veritabanına erişebilen bir uygulama hesabı oluşturun. `SELECT`, `INSERT`, `UPDATE` ve `DELETE` yeterlidir. `config/config.example.php` dosyasını `config/config.php` olarak kopyalayın ve sunucu, port, hesap ve parolayı yerel dosyaya yazın. MAMP için varsayılan proje bağlantısı `127.0.0.1:8889` adresidir.
3. PHP'de `pdo_mysql`, `mbstring`, `fileinfo` ve `gd` uzantılarını etkinleştirin. Web sunucusunun `storage/logs`, `storage/sessions` ve `public/uploads/news` dizinlerine yazabilmesi gerekir. Uygulama Kazakistan saatini UTC+5 olarak kullanır.
4. Proje dizininde çalıştırın. Yerel sunucu zaten çalışıyorsa yeniden başlatmanız gerekmez.

   ```sh
   /Applications/XAMPP/xamppfiles/bin/php -S 127.0.0.1:8000 -t public
   ```

   Başka kurulumlarda PHP ikilisinin yolunu uyarlayın. Belge kökü `public/` olmalıdır.

## Yönetici hesabı ve gösterim

SQL dosyası yönetici hesabı veya parola içermez. Sunumdan önce yerel terminalde bir yönetici oluşturun. Parola ekranda gösterilmez ve iki kez girilir.

```sh
/Applications/XAMPP/xamppfiles/bin/php bin/create_admin.php
```

1. İlk pencerede `http://127.0.0.1:8000/admin/login.php` adresinden giriş yapın. Ziyaretçi için ayrı bir gizli pencere açıp `http://127.0.0.1:8000/` adresine gidin.
2. **Haberler → Yeni kayıt** bölümünde başlık, özet, metin, kategori, kaynak ve yayın zamanı girin. Kullanım hakkı sizde olan bir JPG, PNG veya WebP (en fazla 3 MB) seçin, kullanım hakkını doğrulayın ve **Öne çıkar** kutusunu işaretleyin. Ziyaretçi sayfasını yenileyip haberi öne çıkanlarda ve son haberlerde açın. Düzenleme ekranında işareti kaldırınca yeni haber son haberlerde kalır.
3. **Menü** bölümünde “Duyurular” öğesini `etkinlikler.php` bağlantısıyla ekleyin veya bir öğenin sırasını değiştirin. Yenilenen ziyaretçi menüsünde sonucu gösterin.
4. **Etkinlikler** bölümünde Kazakistan saatine göre yarına bir etkinlik ekleyin. Ana sayfada ve takvimde yer aldığını gösterin. Tarihi geçmiş bir test etkinliği arşivde kalır.
5. Yalnızca sunum için eklediğiniz bir kaydı seçip silme onay ekranını gösterin. Çıkış yapın ve yönetim panelinin yeniden giriş istediğini doğrulayın.

## İçerik ve kontroller

Teslim SQL’i yedi kategorinin her birinde iki kaynaklı Türkçe haber içerir. Haberler özgün yayın bağlantılarını, etkinlikler kendi duyuru bağlantılarını gösterir. Wikimedia Commons fotoğrafları kendi lisanslarıyla ve “Temsili görsel” etiketiyle kullanılır. Mevcut kurulumdaki eski `[DEMO]` kayıtları ayrı olarak işaretlidir. Yeni yüklenen görseller kullanılmadan önce hak sahibinin izni doğrulanmalıdır. Görsel araştırmasının sınırları [görsel notlarında](docs/GORSELLER.md) açıklanır.

`tests/test_public_frontend.php` yalnızca HTTP GET gönderir. Yazma yapan testler için `python3 tests/run_isolated.py` komutu MAMP ve XAMPP altında ayrı bir geçici MySQL örneği ve PHP sunucusu açar. Test dizini ve MySQL soketi geçicidir. Eski demo yükleyicisi teslim kurulumunda gerekli değildir ve mevcut kayıtları değiştirebilir.

Tarayıcıda 320, 375, 390, 768, 820, 1024 ve 1440 piksel genişlikleri seçin. Her sayfada yatay taşmayı ölçmek için `tests/check_layout.js` içeriğini geliştirici konsolunda çalıştırabilirsiniz. Tablet görünümünde menüyü açın ve Escape ile kapanmasını kontrol edin.

## Yapay zekâ kullanım örneği

Codex'e verilen gerçek komuttan bir bölüm: “Реализуй CRUD новостей, загрузку изображений и управление избранными новостями. […] Исправь ошибку отображения пустого блока избранного.”

Oluşturulan işlemler ayrı bir MySQL örneğinde gerçek HTTP formları ile denendi. Eski ana sayfa, hiç seçili haber kalmayınca son haberleri öne çıkanlara da koyuyordu. Bu davranış kaldırıldı ve boş durum metni eklendi. Son haberlerin aynı durumda listelenmeye devam ettiği ayrı ziyaretçi oturumunda kontrol edildi. Yüklemede dosya türü kontrolüne ek olarak fotoğrafın piksel verisi çözümlenip yeniden kodlandı. Test gerçek multipart PNG yüklemesiyle çıktı dosyasını ziyaretçi sayfasından doğruladı.
