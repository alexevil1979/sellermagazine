<?php

return [
    'effective_date' => '2026-12-23',
    'site_label' => 'Resmi Web Sitesi',
    'doc_links_title' => 'Yasal Belgeler',
    'print_pdf' => 'Yazdır / PDF Kaydet',
    'operator_title' => 'Resmi İşletmeci ve Destek İletişimi',
    'operator_text' => ':brand (:url); resmi dijital aktivasyon kodları, hediye kartları, abonelikler ve seyahat eSIM planları sunan bağımsız uluslararası dijital ürün platformudur. Paylaşımlı hesap satışı yapılmaz ve sanal banka kartı (Visa/Mastercard/VCC) verilmez.',

    'terms_title' => 'Genel Teklif ve Satış Koşulları',
    'terms_intro' => 'Bu Genel Teklif ve Satış Koşulları, :url adresinde faaliyet gösteren bağımsız uluslararası platform :brand ("Satıcı") üzerinden dijital ürün satın alan kullanıcıların ("Alıcı") hak ve yükümlülüklerini düzenler. Sipariş oluşturup ödeme yapmak bu koşulların, Gizlilik Politikasının ve İade Politikasının tam kabulü anlamına gelir.',
    'terms_sections' => [
        [
            'title' => '1. Bağımsız Satıcı Statüsü ve USD Fiyatlandırma',
            'paragraphs' => [
                '1.1. :brand bağımsız bir uluslararası dijital ürün satıcısıdır ve Sony, Valve (Steam), Microsoft (Xbox), Nintendo, Apple, Google, Roblox, Riot Games veya Netflix’in resmi mağazası ya da temsilcisi değildir.',
                '1.2. Tüm fiyatlar ve sipariş tutarları ABD Doları (USD) cinsindendir. Üçüncü taraf/paylaşımlı hesap satışı yapılmaz, hesap şifresi talep edilmez ve sanal/fiziki banka kartı (Visa, Mastercard, VCC) satılmaz.',
            ],
        ],
        [
            'title' => '2. Sözleşmenin Konusu ve Ürün Kapsamı',
            'paragraphs' => [
                '2.1. Satıcı geçerli, daha önce kullanılmamış dijital ürünü teslim etmeyi; Alıcı ise ödeme adımında gösterilen USD tutarını ödemeyi kabul eder.',
            ],
            'bullets' => [
                'PSN, Steam, Xbox, Nintendo eShop, Apple, Google Play, Roblox, Razer Gold, Netflix vb. platformlar için hediye kartları ve cüzdan kodları;',
                'Resmi dijital oyun anahtarları ve otomatik Steam Hediyeleri;',
                'Dijital abonelikler ve doğrudan ID yüklemeleri (Telegram Premium, ChatGPT, UID yüklemeleri);',
                'Dijital QR / SM-DP+ ile teslim edilen seyahat eSIM veri paketleri.',
            ],
        ],
        [
            'title' => '3. Sipariş Süreci ve Teslimat Bilgileri',
            'paragraphs' => [
                '3.1. Alıcı ödeme öncesinde tutarı, teslimat modunu ve aktivasyon bölgesini kontrol eder; geçerli e-posta ve gerekiyorsa teslimat parametresini (Steam profil bağlantısı, UID veya @username) girer. Hatalı girilen bilgilerden Satıcı sorumlu değildir.',
            ],
        ],
        [
            'title' => '4. Ödeme Doğrulama ve Güvenlik (FKWallet.io / FreeKassa)',
            'paragraphs' => [
                '4.1. Ödemeler FKWallet.io ve/veya FreeKassa güvenli ödeme ağ geçitleri üzerinden işlenir. :brand kart numarası (PAN), son kullanma tarihi veya CVV saklamaz.',
                '4.2. Siparişler yalnızca sunucudan sunucuya kriptografik webhook/callback doğrulamasından sonra "Ödendi" olarak işaretlenir. Tarayıcı yönlendirmeleri ödeme onayı sayılmaz.',
            ],
        ],
        [
            'title' => '5. Teslimat Modları ve Süreleri',
            'paragraphs' => [
                '5.1. Ödeme doğrulandıktan sonra teslimat ürün kartındaki moda göre başlar:',
            ],
            'bullets' => [
                'Mod A (AES-256 Şifreli Kasa Otomatik Teslimat): genellikle 1–5 dakika;',
                'Mod API (Tedarikçi Otomatik API Teslimatı): genellikle 1–15 dakika;',
                'Mod B (Manuel Operatör Kontrolü): 15 dakika ile 24 saat arası.',
            ],
        ],
        [
            'title' => '6. Bölge Kısıtlamaları ve eSIM Uyumluluğu',
            'paragraphs' => [
                '6.1. Dijital kodlar yayıncılar tarafından bölge kilitlidir (US, TR, EU, UK, JP, CIS, Global). Alıcı ödeme öncesi hesap ülkesini doğrulamalıdır.',
                '6.2. eSIM satın almadan önce cihazın *#06# ile EID gösterdiği ve operatör kilitsiz olduğu doğrulanmalıdır. Her QR kodu yalnızca tek cihaza tanımlanır.',
            ],
        ],
        [
            'title' => '7. Tarafların Hak ve Yükümlülükleri',
            'paragraphs' => [
                '7.1. Satıcı teknik bakım yapma, güvenlik veya arıza halinde hizmeti geçici durdurma, şüpheli siparişleri MANUAL_REVIEW durumuna alma ve dijital kodları AES-256 ile koruma hakkına/yükümlülüğüne sahiptir.',
            ],
        ],
        [
            'title' => '8. Kişisel Veriler ve Gizlilik',
            'paragraphs' => [
                '8.1. Alıcı, siparişin ifası ve güvenlik için verilerinin :url Gizlilik Politikası kapsamında işlenmesini kabul eder; doğru bilgi vermek, şifresini korumak ve yasa dışı kullanımdan kaçınmakla yükümlüdür.',
            ],
        ],
        [
            'title' => '9. İade, İptal ve Kod Talepleri',
            'paragraphs' => [
                '9.1. Kod görüntülenmeden önceki iptaller, teslimat imkansızlığı ve teslimattan önce geçersiz/kullanılmış olduğu doğrulanan kodlar için tam iade yapılır. Görüntülenen geçerli kodlarda bölge hatası nedeniyle iade yapılmaz. Talepler 72 saat içinde iletilmelidir (inceleme 3 iş günü, ödeme 3–10 iş günü).',
            ],
        ],
        [
            'title' => '10. Yürürlük, Değişiklik, Süre ve Fesih',
            'paragraphs' => [
                '10.1. Bu teklif kabul anından itibaren süresiz geçerlidir; güncellemeler :url adresinde yayınlanır ve önceki ödenmiş siparişleri geriye dönük etkilemez. Kullanıcı, açık yükümlülüklerini yerine getirerek 10 takvim günü önceden bildirimle hesabını kapatabilir.',
            ],
        ],
        [
            'title' => '11. Sorumluluk Sınırı, Mücbir Sebep ve Fikri Mülkiyet',
            'paragraphs' => [
                '11.1. Satıcının toplam sorumluluğu ilgili sipariş tutarıyla sınırlıdır. Mücbir sebepler, ağ kesintisi, hatalı giriş ve yayıncı hesap kısıtlamaları Satıcı sorumluluğunda değildir. Tüm ticari markalar hak sahiplerine aittir.',
            ],
        ],
        [
            'title' => '12. Uyuşmazlık Çözümü, Bildirimler ve İletişim',
            'paragraphs' => [
                '12.1. Ödeme itirazı açmadan önce sipariş numaranızla destek ekibimize ulaşın (ilk yanıt 24 saat, çözüm 3–10 iş günü). Resmi bildirimler :url, e-posta veya Telegram üzerinden gönderildikten 24 saat sonra tebliğ edilmiş sayılır. İletişim: :email / :telegram.',
            ],
        ],
    ],

    'privacy_title' => 'Gizlilik Politikası',
    'privacy_intro' => 'Bu Gizlilik Politikası; :brand (:url web sitesi, müşteri paneli, sipariş sorgulama, destek talepleri ve resmi Telegram Bot / Mini App) tarafından kişisel ve teknik verilerin nasıl toplandığını, korunduğunu ve saklandığını açıklar.',
    'privacy_sections' => [
        [
            'title' => '1. Genel Hükümler ve Kapsam',
            'paragraphs' => [
                '1.1. Veri minimizasyonu ilkesi gereği yalnızca siparişlerin yerine getirilmesi, dolandırıcılığın önlenmesi, muhasebe ve destek için gerekli veriler işlenir. Harici ödeme ağ geçitleri kendi gizlilik politikalarına tabidir.',
            ],
        ],
        [
            'title' => '2. Şifreleme ve Depolama Güvenliği',
            'paragraphs' => [
                '2.1. Tüm veri iletimi HTTPS / TLS ile şifrelenir. Dijital kodlar veritabanında AES-256 ile şifrelenerek saklanır ve HMAC-SHA256 ile mükerrer kayda karşı korunur.',
                '2.2. Personel CRM erişimi RBAC ve zorunlu TOTP iki faktörlü doğrulama (2FA) ile korunur. Banka kartı numaraları veya CVV asla saklanmaz.',
            ],
        ],
        [
            'title' => '3. Temel Kavramlar ve Tanımlar',
            'paragraphs' => [
                '3.1. Otomatik işleme, engelleme, anonimleştirme, işleme, veri sorumlusu (:brand), kişisel veri, kullanıcı, aktarım, sınır ötesi aktarım ve imha terimleri yürürlükteki veri koruma mevzuatındaki (152-FZ ve GDPR ilkeleri dahil) anlamlarını taşır.',
            ],
        ],
        [
            'title' => '4. Veri Sorumlusunun Hak ve Yükümlülükleri',
            'paragraphs' => [
                '4.1. Veri sorumlusu, sipariş ifası için doğru veri talep etme ve yasal saklama sürelerinde kayıt tutma hakkına sahiptir; bu politikayı :url adresinde açık tutmak, güvenlik önlemleri almak ve kullanıcı taleplerini yanıtlamakla yükümlüdür.',
            ],
        ],
        [
            'title' => '5. İlgili Kişinin Hak ve Yükümlülükleri',
            'paragraphs' => [
                '5.1. Kullanıcı; verilerine erişim, düzeltme, silme/engelleme, pazarlama bildirimlerini reddetme, rızasını geri çekme ve yetkili mercilere şikayette bulunma haklarına sahiptir.',
            ],
        ],
        [
            'title' => '6. Toplanan Veri Kategorileri',
            'paragraphs' => [
                '6.1. İşlenebilen veriler:',
            ],
            'bullets' => [
                'İletişim: ad, e-posta, isteğe bağlı Telegram @username / ID;',
                'Sipariş ve teslimat: sipariş no, SKU, bölge, USD tutar ve gerekli teslimat girdileri (Steam URL, UID, @username);',
                'Ödeme meta verileri: işlem ID, tutar, para birimi, durum (kart bilgisi hariç);',
                'Teknik güvenlik: IP adresi, User-Agent, dil tercihi, oturum çerezleri ve güvenlik kayıtları.',
            ],
        ],
        [
            'title' => '7. Veri İşleme İlkeleri',
            'paragraphs' => [
                '7.1. Hukuka uygunluk, amaçla sınırlılık, veri minimizasyonu, doğruluk ve sınırlı saklama ilkeleri uygulanır; özel nitelikli hassas veriler işlenmez.',
            ],
        ],
        [
            'title' => '8. Veri İşleme Amaçları',
            'paragraphs' => [
                '8.1. Sözleşmenin ifası, :url ve müşteri paneline erişim, sipariş bildirimleri, dolandırıcılık önleme ve muhasebe. Tanıtım bildirimlerinden çıkmak için :email adresine yazabilirsiniz.',
            ],
        ],
        [
            'title' => '9. Hukuki Dayanak ve İşleme Şartları',
            'paragraphs' => [
                '9.1. Satış sözleşmesi, yürürlükteki veri koruma kanunları ve :url üzerindeki formlarla verilen açık kullanıcı rızasıdır.',
            ],
        ],
        [
            'title' => '10. Çerezler (Cookies) ve Analitik',
            'paragraphs' => [
                '10.1. Oturum güvenliği, CSRF koruması ve dil tercihi için zorunlu çerezler kullanılır. Tarayıcıdan kapatılması sepet ve oturum özelliklerini etkileyebilir.',
            ],
        ],
        [
            'title' => '11. Toplama, Saklama, Güncelleme, Rıza İptali ve Paylaşım',
            'paragraphs' => [
                '11.1. Veriler asla satılmaz; yalnızca FKWallet.io/FreeKassa, API tedarikçileri, e-posta/Telegram altyapısı, Cloudflare ve yasal mercilerle gerekli ölçüde paylaşılır. Hesap profili silme talebine kadar; sipariş/ödeme/iade kayıtları 5 yıl; güvenlik kayıtları en fazla 12 ay saklanır. Güncelleme veya rıza iptali: :email.',
            ],
        ],
        [
            'title' => '12. İşleme Faaliyetleri Listesi',
            'paragraphs' => [
                '12.1. Toplama, kaydetme, sınıflandırma, saklama, güncelleme, kullanma, aktarma, anonimleştirme, engelleme, silme ve imha işlemlerini kapsar.',
            ],
        ],
        [
            'title' => '13. Sınır Ötesi Aktarım ve Gizlilik',
            'paragraphs' => [
                '13.1. Uluslararası teslimat ve altyapı için gereken aktarımlar sözleşme ifasıyla sınırlıdır; yetkili personel gizlilik yükümlülüğü altındadır.',
            ],
        ],
        [
            'title' => '14. Son Hükümler ve İletişim',
            'paragraphs' => [
                '14.1. Hizmet 18 yaş ve üzeri kullanıcılara yöneliktir. Başvurular 10 iş günü içinde yanıtlanır: :email / :telegram. Güncel metin her zaman :url adresindedir.',
            ],
        ],
    ],

    'refunds_title' => 'İade Politikası',
    'refunds_intro' => 'Bu politika :url (:brand) üzerinden verilen siparişlerde iade koşullarını ve süreçlerini tanımlar.',
    'refunds_sections' => [
        [
            'title' => '1. İade Koşulları',
            'paragraphs' => [
                '1.1. Kod atanmadan/görüntülenmeden önceki iptallerde, teknik teslimat imkansızlığında veya teslimat öncesi geçersiz/kullanılmış olduğu doğrulanan kodlarda %100 iade yapılır.',
            ],
        ],
        [
            'title' => '2. İade Edilemeyen Durumlar',
            'paragraphs' => [
                '2.1. Geçerli dijital kodlar görüntülendikten sonra (veya doğru ID’ye yükleme tamamlandıktan sonra) yanlış bölge, nominal, hatalı bilgi ya da eSIM uyumsuzluğu nedeniyle iade edilmez.',
            ],
        ],
        [
            'title' => '3. İade Talebi Nasıl Oluşturulur',
            'paragraphs' => [
                '3.1. Teslimattan itibaren 72 saat içinde müşteri paneli, :url destek talebi, :email veya :telegram üzerinden sipariş numarası ve hata ekran görüntüleriyle başvurun.',
            ],
        ],
        [
            'title' => '4. Kod İnceleme Süreci',
            'paragraphs' => [
                '4.1. İnceleme CRM’de açılır ve gerekirse tedarikçiden/yayıncıdan kullanım zamanı doğrulanır. İnceleme sürerken kodu herkese açık paylaşmayın.',
            ],
        ],
        [
            'title' => '5. İnceleme ve Ödeme Süreleri',
            'paragraphs' => [
                '5.1. İlk inceleme 3 iş günü içinde tamamlanır (yayıncı yanıtı gerekirse en fazla 7 iş günü). Onaylanan iadeler 3–10 iş günü içinde orijinal yöntemle veya FKWallet.io ile ödenir.',
            ],
        ],
        [
            'title' => '6. İletişim',
            'paragraphs' => [
                '6.1. Ödeme itirazı açmadan önce bizimle iletişime geçin: :email / :telegram.',
            ],
        ],
    ],
];
