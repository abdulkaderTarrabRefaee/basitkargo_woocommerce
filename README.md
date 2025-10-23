cat > /mnt/user-data/outputs/GITHUB-RELEASE-GUIDE.md << 'EOF'
# GitHub'a Yükleme Rehberi

Bu rehber, projeyi GitHub'a nasıl yükleyeceğinizi adım adım anlatır.

## 📋 Hazırlık

### 1. GitHub Hesabı

- [GitHub.com](https://github.com)'da hesap oluşturun (ücretsiz)
- Email adresinizi doğrulayın

### 2. Git Kurulumu

Windows:
```bash
https://git-scm.com/download/win adresinden Git'i indirin
```

Mac:
```bash
brew install git
```

Linux:
```bash
sudo apt-get install git
```

### 3. Git Yapılandırması

```bash
git config --global user.name "Adınız"
git config --global user.email "email@example.com"
```

---

## 🚀 GitHub'a Yükleme Adımları

### Adım 1: Repository Oluşturun

1. [GitHub.com](https://github.com)'a gidin
2. Sağ üst köşede **"+"** → **"New repository"**
3. Repository bilgilerini doldurun:

```
Repository name: basit-kargo-woocommerce
Description: Basit Kargo WooCommerce entegrasyonu - Resmi eklentinin çalışmayan sorunları düzeltilmiştir
Public/Private: Public seçin
✅ Add a README file: İşaretLEMEYİN (zaten var)
✅ Add .gitignore: İşaretLEMEYİN (zaten var)
✅ Choose a license: GPL-2.0 seçin
```

4. **"Create repository"** tıklayın

### Adım 2: Projeyi Hazırlayın

Terminal/CMD'de:

```bash
# Yeni klasör oluşturun
mkdir basit-kargo-woocommerce
cd basit-kargo-woocommerce

# Git başlatın
git init

# Tüm dosyaları kopyalayın
# (İndirdiğiniz dosyaları bu klasöre kopyalayın)
```

Kopyalanacak dosyalar:
- basit-kargo-woocommerce-en-FIXED.php
- README.md
- CONTRIBUTING.md
- CHANGELOG.md
- .gitignore
- GITHUB-RELEASE-GUIDE.md (bu dosya)
- FINAL-SOLUTION.md
- diğer dokümantasyon dosyaları

### Adım 3: İlk Commit

```bash
# Tüm dosyaları stage'e alın
git add .

# Commit yapın
git commit -m "feat: initial commit - v3.1.0

- Basit Kargo WooCommerce entegrasyonu
- Doğru API endpoint kullanımı
- Şehir kodu dönüşümü (81 şehir)
- Gelişmiş logging ve debug modu
- API test butonu ve hata yönetimi

Resmi eklentinin çalışmayan sorunları düzeltilmiştir."
```

### Adım 4: GitHub'a Push

```bash
# Remote ekleyin (kendi username'inizi yazın)
git remote add origin https://github.com/[KULLANICI-ADINIZ]/basit-kargo-woocommerce.git

# Branch ismini main yapın
git branch -M main

# GitHub'a gönderin
git push -u origin main
```

İlk kez push yapıyorsanız, GitHub kullanıcı adı ve şifre/token isteyecek.

---

## 🏷️ İlk Release Oluşturma

### Adım 1: Release Sayfası

1. GitHub repository sayfasında
2. Sağ tarafta **"Releases"** → **"Create a new release"**

### Adım 2: Release Bilgileri

```
Tag version: v3.1.0
Release title: v3.1.0 - İlk Stabil Sürüm
```

**Release Description:**

```markdown
# 🎉 Basit Kargo WooCommerce Entegrasyonu v3.1.0

Basit Kargo'nun resmi WooCommerce eklentisinin çalışmayan sorunlarını düzelten gelişmiş entegrasyon.

## ✨ Özellikler

### 🔧 Düzeltilen Sorunlar
- ✅ **API Endpoint**: Doğru `/api/v2/order` endpoint'i kullanılıyor (resmi eklentideki `/barcode` sorunu düzeltildi)
- ✅ **Şehir Kodu**: TR34 → İstanbul otomatik dönüşümü (81 şehir desteği)
- ✅ **Telefon Formatı**: Otomatik düzenleme
- ✅ **Hata Yönetimi**: Detaylı hata mesajları

### 🎯 Yeni Özellikler
- ✅ Debug modu ve kapsamlı logging
- ✅ API test butonu
- ✅ Log görüntüleyici (ayarlar sayfasında)
- ✅ Barcode null desteği
- ✅ Shipment ID ile işlemler

## 📦 Kurulum

1. ZIP dosyasını indirin
2. WordPress Admin → Eklentiler → Yeni Ekle → Eklenti Yükle
3. ZIP'i seçin ve yükleyin
4. Etkinleştir
5. WooCommerce → Basit Kargo → Ayarları yapılandırın

## 📖 Dokümantasyon

- [README](README.md) - Detaylı dokümantasyon
- [CHANGELOG](CHANGELOG.md) - Değişiklik günlüğü
- [CONTRIBUTING](CONTRIBUTING.md) - Katkıda bulunma

## 🐛 Bilinen Sorunlar

Bilinen kritik sorun yok.

## 🙏 Teşekkürler

Bu sürümü kullanan herkese teşekkürler!

## 📞 Destek

- 🐛 Bug: [Issues](https://github.com/[username]/basit-kargo-woocommerce/issues)
- 💡 Öneri: [Issues](https://github.com/[username]/basit-kargo-woocommerce/issues)
```

### Adım 3: ZIP Dosyası Oluşturun

Terminal'de:

```bash
# Plugin dosyasını ZIP yapın
zip -r basit-kargo-woocommerce-v3.1.0.zip basit-kargo-woocommerce-en-FIXED.php README.md CHANGELOG.md
```

Veya manuel olarak:
1. Plugin dosyasını seçin
2. Sağ tık → "Sıkıştır" / "Compress"
3. İsmi: `basit-kargo-woocommerce-v3.1.0.zip`

### Adım 4: ZIP'i Release'e Ekleyin

1. "Attach binaries" bölümüne ZIP'i sürükleyin
2. **"Publish release"** tıklayın

---

## 📝 README'yi Güncelleyin

GitHub repository ana sayfasında görünecek README'yi özelleştirin:

1. Repository sayfasında `README.md` dosyasını açın
2. Edit (kalem ikonu) tıklayın
3. Kendi bilgilerinizi ekleyin:
   - GitHub username
   - Email adresi
   - İletişim bilgileri
4. Commit changes

---

## 🎨 Repository Özelleştirme

### About Bölümü

Repository sayfasında, sağ üst "About" → ⚙️ Settings:

```
Description: Basit Kargo WooCommerce entegrasyonu - Resmi eklentinin sorunları düzeltildi
Website: [varsa sitenizin linki]
Topics: 
  - woocommerce
  - wordpress
  - basit-kargo
  - shipping
  - turkey
  - e-commerce
  - kargo
```

### Social Preview

Settings → Options → Social preview image:
- Bir banner/logo yükleyin (1280x640 px)

---

## 📊 Badges Ekleyin

README.md'nin başına:

```markdown
[![WordPress](https://img.shields.io/badge/WordPress-5.0%2B-blue.svg)](https://wordpress.org/)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-3.0%2B-purple.svg)](https://woocommerce.com/)
[![PHP](https://img.shields.io/badge/PHP-7.2%2B-777BB4.svg)](https://php.net/)
[![License](https://img.shields.io/badge/License-GPL%20v2-green.svg)](LICENSE)
[![GitHub release](https://img.shields.io/github/release/[username]/basit-kargo-woocommerce.svg)](https://github.com/[username]/basit-kargo-woocommerce/releases)
[![GitHub stars](https://img.shields.io/github/stars/[username]/basit-kargo-woocommerce.svg)](https://github.com/[username]/basit-kargo-woocommerce/stargazers)
```

---

## 🔄 Güncellemeler

Yeni sürüm çıkarken:

```bash
# Değişiklikleri yapın
# ...

# Commit
git add .
git commit -m "feat: yeni özellik"

# Tag oluşturun
git tag v3.2.0

# Push
git push origin main --tags

# GitHub'da yeni Release oluşturun
```

---

## 🌟 Tanıtım

### 1. WordPress.org Forumları

[WordPress.org](https://tr.wordpress.org/support/) forumlarında paylaşın.

### 2. WooCommerce Toplulukları

Sosyal medyada ve forumlarda tanıtın:
- Facebook grupları
- Reddit: r/woocommerce
- WordPress Türkiye grupları

### 3. Blog Yazısı

Kendi blogunuzda veya Medium'da yazı yazın:
- Neden oluşturdunuz
- Hangi sorunları çözüyor
- Nasıl kullanılır

### 4. SEO

README.md'de şu kelimeleri kullanın:
- Basit Kargo
- WooCommerce
- WordPress eklentisi
- Kargo entegrasyonu
- Türkiye kargo
- E-ticaret

---

## 📧 Basit Kargo'ya Bildirin

Opsiyonel: Basit Kargo'ya email gönderin:

```
Konu: WooCommerce Entegrasyon Eklentisi Geliştirildi

Merhaba Basit Kargo Ekibi,

Resmi WooCommerce eklentinizde yaşanan sorunları çözen 
yeni bir entegrasyon eklentisi geliştirdim.

Düzeltilen sorunlar:
- API endpoint hatası (/barcode sorunu)
- Şehir kodu dönüşümü
- Hata yönetimi
- Debug özellikleri

GitHub: [link]

Toplulukla paylaşmak istedim.

Saygılarımla,
[İsminiz]
```

---

## ✅ Kontrol Listesi

GitHub'a yüklemeden önce:

- [ ] Tüm dosyalar hazır
- [ ] README.md tamamlanmış
- [ ] Email ve username bilgileri güncellenmiş
- [ ] .gitignore oluşturulmuş
- [ ] LICENSE dosyası var
- [ ] CHANGELOG.md güncel
- [ ] Test edildi ve çalışıyor
- [ ] Screenshot/GIF varsa eklendi
- [ ] API token gibi hassas bilgiler yok

---

## 🎉 Tamamlandı!

Projeniz artık GitHub'da! 

**Repository URL'niz:**
```
https://github.com/[KULLANICI-ADINIZ]/basit-kargo-woocommerce
```

Şimdi yapabilecekleriniz:
- ⭐ Yıldız toplayın
- 🐛 Issue'ları takip edin
- 🤝 Pull Request kabul edin
- 📈 Projeyi geliştirin
- 🌟 Toplulukla paylaşın

**Başarılar! 🚀**
EOF
cat /mnt/user-data/outputs/GITHUB-RELEASE-GUIDE.md
Output

# GitHub'a Yükleme Rehberi

Bu rehber, projeyi GitHub'a nasıl yükleyeceğinizi adım adım anlatır.

## 📋 Hazırlık

### 1. GitHub Hesabı

- [GitHub.com](https://github.com)'da hesap oluşturun (ücretsiz)
- Email adresinizi doğrulayın

### 2. Git Kurulumu

Windows:
```bash
https://git-scm.com/download/win adresinden Git'i indirin
```

Mac:
```bash
brew install git
```

Linux:
```bash
sudo apt-get install git
```

### 3. Git Yapılandırması

```bash
git config --global user.name "Adınız"
git config --global user.email "email@example.com"
```

---

## 🚀 GitHub'a Yükleme Adımları

### Adım 1: Repository Oluşturun

1. [GitHub.com](https://github.com)'a gidin
2. Sağ üst köşede **"+"** → **"New repository"**
3. Repository bilgilerini doldurun:

```
Repository name: basit-kargo-woocommerce
Description: Basit Kargo WooCommerce entegrasyonu - Resmi eklentinin çalışmayan sorunları düzeltilmiştir
Public/Private: Public seçin
✅ Add a README file: İşaretLEMEYİN (zaten var)
✅ Add .gitignore: İşaretLEMEYİN (zaten var)
✅ Choose a license: GPL-2.0 seçin
```

4. **"Create repository"** tıklayın

### Adım 2: Projeyi Hazırlayın

Terminal/CMD'de:

```bash
# Yeni klasör oluşturun
mkdir basit-kargo-woocommerce
cd basit-kargo-woocommerce

# Git başlatın
git init

# Tüm dosyaları kopyalayın
# (İndirdiğiniz dosyaları bu klasöre kopyalayın)
```

Kopyalanacak dosyalar:
- basit-kargo-woocommerce-en-FIXED.php
- README.md
- CONTRIBUTING.md
- CHANGELOG.md
- .gitignore
- GITHUB-RELEASE-GUIDE.md (bu dosya)
- FINAL-SOLUTION.md
- diğer dokümantasyon dosyaları

### Adım 3: İlk Commit

```bash
# Tüm dosyaları stage'e alın
git add .

# Commit yapın
git commit -m "feat: initial commit - v3.1.0

- Basit Kargo WooCommerce entegrasyonu
- Doğru API endpoint kullanımı
- Şehir kodu dönüşümü (81 şehir)
- Gelişmiş logging ve debug modu
- API test butonu ve hata yönetimi

Resmi eklentinin çalışmayan sorunları düzeltilmiştir."
```

### Adım 4: GitHub'a Push

```bash
# Remote ekleyin (kendi username'inizi yazın)
git remote add origin https://github.com/[KULLANICI-ADINIZ]/basit-kargo-woocommerce.git

# Branch ismini main yapın
git branch -M main

# GitHub'a gönderin
git push -u origin main
```

İlk kez push yapıyorsanız, GitHub kullanıcı adı ve şifre/token isteyecek.

---

## 🏷️ İlk Release Oluşturma

### Adım 1: Release Sayfası

1. GitHub repository sayfasında
2. Sağ tarafta **"Releases"** → **"Create a new release"**

### Adım 2: Release Bilgileri

```
Tag version: v3.1.0
Release title: v3.1.0 - İlk Stabil Sürüm
```

**Release Description:**

```markdown
# 🎉 Basit Kargo WooCommerce Entegrasyonu v3.1.0

Basit Kargo'nun resmi WooCommerce eklentisinin çalışmayan sorunlarını düzelten gelişmiş entegrasyon.

## ✨ Özellikler

### 🔧 Düzeltilen Sorunlar
- ✅ **API Endpoint**: Doğru `/api/v2/order` endpoint'i kullanılıyor (resmi eklentideki `/barcode` sorunu düzeltildi)
- ✅ **Şehir Kodu**: TR34 → İstanbul otomatik dönüşümü (81 şehir desteği)
- ✅ **Telefon Formatı**: Otomatik düzenleme
- ✅ **Hata Yönetimi**: Detaylı hata mesajları

### 🎯 Yeni Özellikler
- ✅ Debug modu ve kapsamlı logging
- ✅ API test butonu
- ✅ Log görüntüleyici (ayarlar sayfasında)
- ✅ Barcode null desteği
- ✅ Shipment ID ile işlemler

## 📦 Kurulum

1. ZIP dosyasını indirin
2. WordPress Admin → Eklentiler → Yeni Ekle → Eklenti Yükle
3. ZIP'i seçin ve yükleyin
4. Etkinleştir
5. WooCommerce → Basit Kargo → Ayarları yapılandırın

## 📖 Dokümantasyon

- [README](README.md) - Detaylı dokümantasyon
- [CHANGELOG](CHANGELOG.md) - Değişiklik günlüğü
- [CONTRIBUTING](CONTRIBUTING.md) - Katkıda bulunma

## 🐛 Bilinen Sorunlar

Bilinen kritik sorun yok.

## 🙏 Teşekkürler

Bu sürümü kullanan herkese teşekkürler!

## 📞 Destek

- 🐛 Bug: [Issues](https://github.com/[username]/basit-kargo-woocommerce/issues)
- 💡 Öneri: [Issues](https://github.com/[username]/basit-kargo-woocommerce/issues)
```

### Adım 3: ZIP Dosyası Oluşturun

Terminal'de:

```bash
# Plugin dosyasını ZIP yapın
zip -r basit-kargo-woocommerce-v3.1.0.zip basit-kargo-woocommerce-en-FIXED.php README.md CHANGELOG.md
```

Veya manuel olarak:
1. Plugin dosyasını seçin
2. Sağ tık → "Sıkıştır" / "Compress"
3. İsmi: `basit-kargo-woocommerce-v3.1.0.zip`

### Adım 4: ZIP'i Release'e Ekleyin

1. "Attach binaries" bölümüne ZIP'i sürükleyin
2. **"Publish release"** tıklayın

---

## 📝 README'yi Güncelleyin

GitHub repository ana sayfasında görünecek README'yi özelleştirin:

1. Repository sayfasında `README.md` dosyasını açın
2. Edit (kalem ikonu) tıklayın
3. Kendi bilgilerinizi ekleyin:
   - GitHub username
   - Email adresi
   - İletişim bilgileri
4. Commit changes

---

## 🎨 Repository Özelleştirme

### About Bölümü

Repository sayfasında, sağ üst "About" → ⚙️ Settings:

```
Description: Basit Kargo WooCommerce entegrasyonu - Resmi eklentinin sorunları düzeltildi
Website: [varsa sitenizin linki]
Topics: 
  - woocommerce
  - wordpress
  - basit-kargo
  - shipping
  - turkey
  - e-commerce
  - kargo
```

### Social Preview

Settings → Options → Social preview image:
- Bir banner/logo yükleyin (1280x640 px)

---

## 📊 Badges Ekleyin

README.md'nin başına:

```markdown
[![WordPress](https://img.shields.io/badge/WordPress-5.0%2B-blue.svg)](https://wordpress.org/)
[![WooCommerce](https://img.shields.io/badge/WooCommerce-3.0%2B-purple.svg)](https://woocommerce.com/)
[![PHP](https://img.shields.io/badge/PHP-7.2%2B-777BB4.svg)](https://php.net/)
[![License](https://img.shields.io/badge/License-GPL%20v2-green.svg)](LICENSE)
[![GitHub release](https://img.shields.io/github/release/[username]/basit-kargo-woocommerce.svg)](https://github.com/[username]/basit-kargo-woocommerce/releases)
[![GitHub stars](https://img.shields.io/github/stars/[username]/basit-kargo-woocommerce.svg)](https://github.com/[username]/basit-kargo-woocommerce/stargazers)
```

---

## 🔄 Güncellemeler

Yeni sürüm çıkarken:

```bash
# Değişiklikleri yapın
# ...

# Commit
git add .
git commit -m "feat: yeni özellik"

# Tag oluşturun
git tag v3.2.0

# Push
git push origin main --tags

# GitHub'da yeni Release oluşturun
```

---

## 🌟 Tanıtım

### 1. WordPress.org Forumları

[WordPress.org](https://tr.wordpress.org/support/) forumlarında paylaşın.

### 2. WooCommerce Toplulukları

Sosyal medyada ve forumlarda tanıtın:
- Facebook grupları
- Reddit: r/woocommerce
- WordPress Türkiye grupları

### 3. Blog Yazısı

Kendi blogunuzda veya Medium'da yazı yazın:
- Neden oluşturdunuz
- Hangi sorunları çözüyor
- Nasıl kullanılır

### 4. SEO

README.md'de şu kelimeleri kullanın:
- Basit Kargo
- WooCommerce
- WordPress eklentisi
- Kargo entegrasyonu
- Türkiye kargo
- E-ticaret

---

## 📧 Basit Kargo'ya Bildirin

Opsiyonel: Basit Kargo'ya email gönderin:

```
Konu: WooCommerce Entegrasyon Eklentisi Geliştirildi

Merhaba Basit Kargo Ekibi,

Resmi WooCommerce eklentinizde yaşanan sorunları çözen 
yeni bir entegrasyon eklentisi geliştirdim.

Düzeltilen sorunlar:
- API endpoint hatası (/barcode sorunu)
- Şehir kodu dönüşümü
- Hata yönetimi
- Debug özellikleri

GitHub: [link]

Toplulukla paylaşmak istedim.

Saygılarımla,
[İsminiz]
```

---

## ✅ Kontrol Listesi

GitHub'a yüklemeden önce:

- [ ] Tüm dosyalar hazır
- [ ] README.md tamamlanmış
- [ ] Email ve username bilgileri güncellenmiş
- [ ] .gitignore oluşturulmuş
- [ ] LICENSE dosyası var
- [ ] CHANGELOG.md güncel
- [ ] Test edildi ve çalışıyor
- [ ] Screenshot/GIF varsa eklendi
- [ ] API token gibi hassas bilgiler yok

---

## 🎉 Tamamlandı!

Projeniz artık GitHub'da! 

**Repository URL'niz:**
```
https://github.com/[KULLANICI-ADINIZ]/basit-kargo-woocommerce
```

Şimdi yapabilecekleriniz:
- ⭐ Yıldız toplayın
- 🐛 Issue'ları takip edin
- 🤝 Pull Request kabul edin
- 📈 Projeyi geliştirin
- 🌟 Toplulukla paylaşın

**Başarılar! 🚀**