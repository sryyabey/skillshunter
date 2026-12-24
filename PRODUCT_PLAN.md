# SkillsHunter ürün geliştirme notları

Tarih: 24 Aralık 2026
Durum: Görev rehberi ve geri bildirim altyapısı uygulandı; ana sayfa listeleme önerileri beklemede.

## Öncelikli pilot

- Tek bir görev sayfasıyla başla; aday: toplantı notundan karar ve görev listesi çıkarma.
- Mevcut bir prompt ve iki uygun skill'i ilişkilendir; içerikleri kopyalama.
- Aynı girdide normal istek, hazır prompt ve skill sonuçlarını karşılaştır.
- Kullanım durumuna göre tercih gerekçesi, sınırlamalar ve doğrulanmış başlama adımları göster.
- TodayReview kayıtlarını deneme kanıtı olarak bağla; örnek içerik ile gözlemlenmiş çıktıyı ayır.
- Kaynak sürümü değiştiğinde eski denemenin hangi sürüme ait olduğunu belirt.
- Prompt değişken formunu ve kopyalama işlevini yeniden kullan.
- Öneri tıklaması, başarılı kopyalama/indirme ve kullanım sonucu olaylarını ölç.
- Sonraki adım: araç bilgisiyle Çalıştı / Kısmen / Çalışmadı geri bildirimi.
- Bülteni ve geniş kapsamlı hedef kitle değişikliğini pilot sonuçlarından sonra değerlendir.

## Ana sayfa listeleme önerisi

Mevcut durum: browseCatalog(), verified_at ve id sırasını temel alır; aynı GitHub
deposundan gelen kayıtları gruplar ve her grubun ilk kaydını diğerlerinden önce
yerleştirir. Rastgele seçim yoktur; depo çeşitliliği önceliklidir. Fayda veya
deneme sonucu sıralama ölçütü değildir. Arama ve kategori sonuçları farklı akıştadır.

Önerilen düzen (henüz uygulanmadı):

1. Üstte görev girişleri; pilot görevler hazır oldukça bağlantıları görev sayfalarına taşı.
2. Editörün gerekçeyle seçtiği küçük, sıralı bir Başlangıç için öneriler bölümü.
3. Yayımlanmış TodayAI kayıtlarından Son denemeler; beceri sürümüyle ilişkiyi göster.
4. Ayrı katalog bölümünde sıralama seçenekleri: son onaylanan, en çok faydalı bulunan,
   ada göre. Aramada varsayılan seçenek alaka olsun.
5. Önerilen sırasını otomatik kalite iddiası gibi sunma; seçim gerekçesini göster.
6. Sırf yeni veya çok oy almış olduğu için bir kaydı test edilmiş sayma.
7. Liste kartında editor_note yerine kısa fayda açıklaması olan summary'yi kullan;
   araç/gereksinim bilgisini ve varsa gerçek deneme bağlantısını görünür yap.
8. İlgili skill önerilerinde yalnız aynı kategori ve yenilik yerine görev benzerliğini kullan.

İlk uygulama kapsamı: küçük editör seçkisi, summary odaklı kartlar, açık sıralama
seçenekleri ve tek görev pilotu. Kataloğun tamamı için deneme yapma zorunluluğu yoktur.

## Uygulananlar — 24 Aralık 2026

- /tasks ve /tasks/{slug}; panelde Catalog → Task Guides yönetimi.
- Göreve özel kurulum gerektirmeyen başlangıç formu ve yayımlanmış skill/prompt bağlantıları.
- Ortak örnek girdi + kontrol listesi; aynı girdi ve güncel kaynak sürümündeki TodayAI sonuçları.
- İsteğe bağlı başlangıç denemesi kaydı; başlangıç talimatı veya girdi değişince eski kanıt temizlenir.
- Skill/prompt detayında yayımlanmış TodayAI denemeleri ve eski sürüm uyarıları.
- Skill detayında kaynağa dayalı kurulum/sınırlama özeti; desteklenmeyen alanlar açıkça eksik gösterilir.
- Araç bilgisiyle Çalıştı / Kısmen / Çalışmadı; oturum ve araç başına güncellenebilir sonuç.
- Güncel içerik sürümüne ait anonim topluluk toplamları; bunlar doğrulanmış test olarak sunulmaz.
- GTM dataLayer olayları: recommendation_open, catalog_copy_success,
  catalog_download_requested, catalog_outcome_recorded. Kullanıcı metni gönderilmez.
- İlgili skill önerileri kategori yanında başlık/konu eşleşmesini kullanır.
- Ana sayfa sıralaması ve liste kartları değiştirilmedi.

### Ortama uygulama ve içerik durumu

- `php artisan migrate --force`
- `php artisan db:seed --class=TaskGuidePilotSeeder --force`
- Seeder, meeting-notes rehberini örnek girdi, başlangıç talimatı ve kontrol listesiyle
  taslak olarak oluşturur. Yeniden çalıştırılması editör değişikliklerini ezmez.
- Panelden gerçek katalogdaki bir prompt ve iki uygun skill seçilerek kullanım adımları
  kaynak ve araç üzerinde doğrulanmalı. Deneme sonuçları üretilmiş gibi kaydedilmedi.
- Karşılaştırma için TodayAI denemelerinde rehberdeki ortak girdi kullanılmalı.
- GTM olayları hazırdır; GA4'e aktarım için GTM konteynerinde olay tetikleyicileri ve
  GA4 etiketleri ayrıca yapılandırılmalıdır. Konteyner bu çalışma sırasında değiştirilmedi.
- Bu oturumda yerel MySQL bağlantısı ortam izinleri nedeniyle açılamadı; gerçek veritabanına
  migration/seeder uygulanmadı. Doğrulama SQLite test veritabanında yapılır.

### Doğrulama

- TaskGuide, CatalogOutcome, TodayReview, SkillCatalog, PromptCatalog ve SkillComparison:
  58 test, 523 assertion başarılı.
- Kopyalama başarı/hata ölçümü ve tarayıcıda yerel girdi hazırlama: 3 betik kontrolü başarılı.
- Blade derleme, JavaScript sözdizimi, Pint ve diff boşluk kontrolleri başarılı.
- Mevcut iki eski test beklentisi düzeltildi: HTML içindeki prompt bağlantısı metni
  metin olarak kontrol ediliyor; sitemap beklentisi mevcut Today sayfasını da içeriyor.
- İlk uygulama aşamasında canlı ortam veya gerçek model çalıştırması yapılmamıştı.
  Sonraki pilot çalışması aşağıda ayrıca kaydedildi.

## Meeting Notes gerçek pilot denemesi — 24 Aralık 2026

- Başlangıç promptu, Default Meeting Summary, Claude Office Meeting Notes ve AIPOCH
  Meeting Minutes Generator aynı örnek notlarla ayrı geçici ChatGPT web sohbetlerinde denendi.
- Arayüz her denemede Hızlı modunu gösterdi; tam model sürümü görünmüyordu. Hesap
  kişiselleştirmesi açıktı. Her seçenek için bir deneme yapıldı; kontrollü başarı oranı,
  gecikme, kurulum veya entegrasyon testi olduğu iddia edilmiyor.
- Promptta yalnız `${language}` → English değiştirildi ve boş transkript alanı dolduruldu.
- Skill'lerde tam kayıtlı SKILL.md metni kullanıldı; araç kullanmayan, dosya üretmeyen
  metin denemesi istendi. Eksik zorunlu alanlar uydurulmadan sorulmalıydı.
- Başlangıç promptu ve kısa katalog promptu temel bilgileri korudu. Office skill'i
  daha ayrıntılı yapı üretti; bu denemede belirsiz alanları atamadı. Kaynaktaki
  varsayılan düzenleyiciye atama kuralı genel kullanım için hâlâ bir sınırlama.
- AIPOCH skill'i eksik meeting_type ve araçsız ortamda sağlanamayan hazırlık zamanını
  istedi ve durdu. Bu koşulda tutanak kalitesi test edilmiş sayılmıyor.
- Gözlenen yanıtlar, yöntemler, yönerge ve girdi SHA-256 değerleri sürümlenebilir veri
  dosyasında: database/seeders/data/meeting-notes-trial.json.
- Canlı panelde başlangıç çıktısı, yöntem, model etiketi ve tarih taslak rehbere kaydedildi.
- Rehber başına karşılaştırma kayıtları günlük TodayAI kotasından bağımsız tutulur;
  yönergeler veya örnek girdi değiştiğinde eski sonuç açıkça tarihsel olarak işaretlenir.
- Sunucuya bu kod alındıktan sonra tüm seçkiyi ve sonuçları ekleyip yayımlama komutu:
  `php artisan task-guides:import-meeting-notes --publish`
- Yeni migration gerekmiyor. Komut farklı editör seçkisini, farklı başlangıç kanıtını,
  değişmiş girdiyi veya değişmiş kaynak yönergelerini ezmez; böyle bir durumda durur.
