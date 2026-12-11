#!/usr/bin/env python3
"""Yasal metin şablonlarını (TR/EN/RU) 002_legal_pages.sql göçüne dönüştürür.

Metinlerdeki {unvan} {adres} {eposta} {telefon} {vergi} {mersis} {site} yer tutucuları
SiteController::legal içinde Yönetim → Ayarlar → Şirket ve iletişim değerleriyle doldurulur.
Göç INSERT IGNORE kullanır: yöneticinin daha önce girdiği metinlerin üzerine yazmaz.
Kullanım: python3 tools/legal/build_legal.py
"""
from pathlib import Path

ROOT = Path(__file__).resolve().parents[2]
OUT = ROOT / 'database/migrations/002_legal_pages.sql'

TR_IDENT = """Veri sorumlusu / satıcı: {unvan}
Adres: {adres}
E-posta: {eposta}
Telefon: {telefon}
Vergi dairesi / no: {vergi}
MERSİS no: {mersis}
İnternet sitesi: {site}"""

EN_IDENT = """Data controller / seller: {unvan}
Address: {adres}
E-mail: {eposta}
Phone: {telefon}
Tax office / no: {vergi}
MERSIS no: {mersis}
Website: {site}"""

RU_IDENT = """Ответственный за обработку данных / продавец: {unvan}
Адрес: {adres}
E-mail: {eposta}
Телефон: {telefon}
Налоговая инспекция / номер: {vergi}
Номер MERSIS: {mersis}
Сайт: {site}"""

EN_NOTE = "This is a translation provided for convenience. In case of any discrepancy, the Turkish version prevails."
RU_NOTE = "Это перевод для удобства. В случае расхождений преимущественную силу имеет текст на турецком языке."

PAGES = {}

# ---------------------------------------------------------------- KVKK
PAGES[('kvkk', 'tr')] = ('KVKK Aydınlatma Metni', f"""Bu metin, 6698 sayılı Kişisel Verilerin Korunması Kanunu’nun (“KVKK”) 10. maddesi ve Aydınlatma Yükümlülüğünün Yerine Getirilmesinde Uyulacak Usul ve Esaslar Hakkında Tebliğ uyarınca, {{site}} adresinde sunulan dijital davetiye hizmeti (“Hizmet”) kapsamında işlenen kişisel veriler hakkında sizi bilgilendirmek amacıyla hazırlanmıştır.

1. Veri sorumlusu
{TR_IDENT}

2. İşlenen kişisel veriler
Müşteri (davetiye satın alan kişi) için:
• Kimlik ve iletişim: ad soyad, e-posta adresi, telefon numarası.
• Hesap bilgileri: şifrenin geri döndürülemez özeti (şifrenin kendisi saklanmaz), dil tercihi, oturum bilgileri.
• Sipariş ve ödeme işlem bilgileri: sipariş numarası, seçilen tema/paket/ek hizmetler, tutar, ödeme durumu ve tarihi. Kart bilgileriniz tarafımızca alınmaz ve saklanmaz; kartlı ödemelerde bu bilgiler doğrudan ödeme kuruluşu PayTR tarafından işlenir.
• Davetiye içeriği: davetiyede yer almasını istediğiniz çift ve aile isimleri, tarih, saat, mekân ve adres bilgisi, iletişim numaraları, notlar ve yüklediğiniz fotoğraflar.
• Yazışmalar: iletişim formu, e-posta ve WhatsApp üzerinden ilettiğiniz mesajlar, revizyon talepleri.
Davetli (LCV formunu dolduran kişi) için:
• Ad soyad, katılım durumu, kişi sayısı, isteğe bağlı olarak telefon ve not.
Tüm ziyaretçiler için:
• İşlem güvenliği bilgileri: IP adresi, tarih-saat, tarayıcı bilgisi ve güvenlik kayıtları (ör. hatalı giriş denemeleri).

3. İşleme amaçları
• Sipariş sözleşmesinin kurulması ve ifası: davetiyenin hazırlanması, revizyonların yönetimi, yayınlanması ve size teslim edilmesi.
• Ödemenin alınması ve muhasebe/fatura yükümlülüklerinin yerine getirilmesi.
• Siparişinizle ilgili bilgilendirmelerin (sipariş, taslak, onay, yayın bildirimi, şifre sıfırlama) e-posta ile gönderilmesi.
• Davetlilerin LCV yanıtlarının toplanıp davetiye sahibine sunulması.
• Talep ve şikâyetlerin yanıtlanması.
• Bilgi güvenliğinin sağlanması, kötüye kullanımın önlenmesi ve hukuki yükümlülüklerin yerine getirilmesi.
Kişisel verileriniz ticari elektronik ileti (reklam) gönderimi amacıyla kullanılmaz.

4. Hukuki sebepler
Kişisel verileriniz KVKK m.5/2 uyarınca; (c) bir sözleşmenin kurulması veya ifasıyla doğrudan ilgili olması, (ç) veri sorumlusunun hukuki yükümlülüğünü yerine getirebilmesi (ör. 213 sayılı Vergi Usul Kanunu, 6563 sayılı Kanun ve 5651 sayılı Kanun kapsamındaki saklama yükümlülükleri), (e) bir hakkın tesisi, kullanılması veya korunması ve (f) temel hak ve özgürlüklerinize zarar vermemek kaydıyla meşru menfaatlerimiz hukuki sebeplerine dayanılarak işlenir.
Davetiyede yayınlanmasını istediğiniz isim, fotoğraf, adres ve telefon bilgileri, davetiyenin bağlantıya sahip herkes tarafından görüntülenebileceğini bilerek tarafınızca alenileştirilir (m.5/2-d). Davetiyede başka kişilere (ör. aile üyeleri) ait bilgi veya fotoğraf kullanıyorsanız, bu kişileri bilgilendirmek ve gerekli rızalarını almak sizin sorumluluğunuzdadır.

5. Aktarım
Kişisel verileriniz yalnızca yukarıdaki amaçlarla sınırlı olarak:
• Kartlı ödeme alınması hâlinde ödeme kuruluşu PayTR Ödeme ve Elektronik Para Kuruluşu A.Ş.’ye,
• Sitenin barındırıldığı sunucu (hosting) hizmet sağlayıcısına ve e-posta gönderim hizmet sağlayıcısına,
• Talep edilmesi hâlinde yetkili kamu kurum ve kuruluşlarına ve yargı mercilerine
aktarılabilir. Davetiyede yer alan konum bilgisi için harita, yalnızca ziyaretçi haritayı açmayı seçerse Google haritalar hizmetinden yüklenir; bu durumda ziyaretçinin IP adresi Google tarafından işlenir. WhatsApp üzerinden iletişim kurmayı seçmeniz hâlinde mesajlarınız WhatsApp (Meta) altyapısı üzerinden iletilir. Bu hizmet sağlayıcıların sunucuları yurt dışında bulunabileceğinden, bu aktarımlar KVKK m.9’daki şartlara uygun olarak gerçekleştirilir.

6. Toplama yöntemi
Kişisel verileriniz; Sitedeki üyelik, sipariş, davetiye bilgi ve LCV formları, iletişim formu, e-posta ve WhatsApp yazışmaları aracılığıyla elektronik ortamda ve kısmen otomatik yollarla (ör. güvenlik kayıtları) toplanır.

7. Saklama süresi
Hesap ve sipariş verileri, sözleşme ilişkisi süresince ve ardından ilgili mevzuattaki zamanaşımı ve saklama süreleri (ticari defter ve belgeler için 10 yıla kadar) boyunca saklanır. Davetiye içeriği ve LCV yanıtları, davetiye yayından kaldırılıp hesabınızdan silindiğinde veya silinmesini talep ettiğinizde, yasal saklama yükümlülüğü bulunmayan kısımlarıyla birlikte silinir veya anonim hâle getirilir. Güvenlik kayıtları mevzuatın öngördüğü süre boyunca tutulur.

8. Haklarınız (KVKK m.11)
Veri sahibi olarak; kişisel verilerinizin işlenip işlenmediğini öğrenme, işlenmişse buna ilişkin bilgi talep etme, işlenme amacını ve amacına uygun kullanılıp kullanılmadığını öğrenme, yurt içinde veya yurt dışında aktarıldığı üçüncü kişileri bilme, eksik veya yanlış işlenmişse düzeltilmesini isteme, KVKK m.7 çerçevesinde silinmesini veya yok edilmesini isteme, bu işlemlerin aktarıldığı üçüncü kişilere bildirilmesini isteme, münhasıran otomatik sistemlerle analiz edilmesi suretiyle aleyhinize bir sonucun ortaya çıkmasına itiraz etme ve kanuna aykırı işleme sebebiyle zarara uğramanız hâlinde zararın giderilmesini talep etme haklarına sahipsiniz.

9. Başvuru
Taleplerinizi, Veri Sorumlusuna Başvuru Usul ve Esasları Hakkında Tebliğ’e uygun olarak, kimliğinizi doğrulayacak bilgilerle birlikte {{eposta}} adresine e-posta göndererek veya {{adres}} adresine yazılı olarak iletebilirsiniz. Başvurunuz en geç 30 gün içinde ücretsiz olarak sonuçlandırılır; işlemin ayrıca bir maliyet gerektirmesi hâlinde Kurul’ca belirlenen tarifedeki ücret alınabilir.""")

PAGES[('kvkk', 'en')] = ('Personal Data Protection Notice (KVKK)', f"""{EN_NOTE}

This notice is provided under Article 10 of the Turkish Personal Data Protection Law No. 6698 (“KVKK”) to inform you about the personal data processed in connection with the digital invitation service offered at {{site}} (the “Service”).

1. Data controller
{EN_IDENT}

2. Personal data processed
For customers (persons who purchase an invitation):
• Identity and contact: full name, e-mail address, phone number.
• Account data: an irreversible hash of your password (the password itself is not stored), language preference, session data.
• Order and payment transaction data: order number, selected theme/package/add-ons, amount, payment status and date. We do not receive or store your card details; for card payments these are processed directly by the payment institution PayTR.
• Invitation content: the names of the couple and families, date, time, venue and address, contact numbers, notes and photos you upload.
• Correspondence: messages you send via the contact form, e-mail or WhatsApp, and revision requests.
For guests (persons who fill in the RSVP form):
• Name, attendance, number of people and, optionally, phone and note.
For all visitors:
• Security data: IP address, date and time, browser information and security logs (e.g. failed login attempts).

3. Purposes
• Concluding and performing the order contract: preparing the invitation, managing revisions, publishing it and delivering it to you.
• Collecting payment and meeting accounting and invoicing obligations.
• Sending order-related notifications by e-mail (order, draft, approval, publication, password reset).
• Collecting guests’ RSVP answers and presenting them to the invitation owner.
• Responding to requests and complaints.
• Ensuring information security, preventing misuse and meeting legal obligations.
Your personal data is not used to send commercial electronic messages (advertising).

4. Legal grounds
Your data is processed under KVKK Art. 5/2: (c) it is directly necessary for concluding or performing a contract, (ç) it is necessary for us to meet a legal obligation (e.g. retention duties under the Tax Procedure Law No. 213, Law No. 6563 and Law No. 5651), (e) it is necessary to establish, exercise or protect a right, and (f) our legitimate interests, provided your fundamental rights and freedoms are not harmed.
The names, photos, address and phone numbers you choose to show on the invitation are made public by you, knowing that anyone with the link can view the invitation (Art. 5/2-d). If you use information or photos of other people (e.g. family members), it is your responsibility to inform them and obtain any consent required.

5. Transfers
Your personal data may be transferred, only for the purposes above, to:
• the payment institution PayTR Ödeme ve Elektronik Para Kuruluşu A.Ş. when a card payment is taken,
• the hosting provider of the website and the e-mail delivery provider,
• competent public authorities and courts upon request.
The map for the venue location is loaded from the Google Maps service only if a visitor chooses to open it; in that case the visitor’s IP address is processed by Google. If you choose to contact us via WhatsApp, your messages are carried by WhatsApp (Meta). As the servers of these providers may be located abroad, such transfers are carried out in line with KVKK Art. 9.

6. Method of collection
Your personal data is collected electronically through the registration, order, invitation details and RSVP forms, the contact form, e-mail and WhatsApp correspondence, and partly by automated means (e.g. security logs).

7. Retention
Account and order data is kept for the duration of the contract and afterwards for the limitation and retention periods set by law (up to 10 years for commercial books and records). Invitation content and RSVP answers are deleted or anonymised when the invitation is removed and deleted from your account or when you request deletion, except for parts we are legally required to keep. Security logs are kept for the period required by law.

8. Your rights (KVKK Art. 11)
You have the right to learn whether your personal data is processed; request information about it; learn the purpose of processing and whether it is used accordingly; know the third parties to whom it is transferred in Türkiye or abroad; request correction if it is incomplete or inaccurate; request deletion or destruction under KVKK Art. 7; request that such actions be notified to third parties to whom the data was transferred; object to a result against you arising solely from automated analysis; and claim compensation for damage caused by unlawful processing.

9. How to apply
You can send your requests, with information that allows us to verify your identity, by e-mail to {{eposta}} or in writing to {{adres}}, in line with the Communiqué on the Procedures and Principles of Application to the Data Controller. Your request will be concluded free of charge within 30 days at the latest; if the action requires an additional cost, the fee set by the Board may be charged.""")

PAGES[('kvkk', 'ru')] = ('Уведомление о защите персональных данных (KVKK)', f"""{RU_NOTE}

Настоящее уведомление составлено в соответствии со статьёй 10 Закона Турции № 6698 «О защите персональных данных» (KVKK) и информирует вас о персональных данных, обрабатываемых в связи с услугой цифровых приглашений на сайте {{site}} («Услуга»).

1. Ответственный за обработку данных
{RU_IDENT}

2. Какие данные обрабатываются
Для клиентов (покупателей приглашения):
• Идентификационные и контактные данные: имя и фамилия, e-mail, номер телефона.
• Данные аккаунта: необратимый хеш пароля (сам пароль не хранится), выбранный язык, данные сессии.
• Данные заказа и платежа: номер заказа, выбранные тема, пакет и дополнения, сумма, статус и дата оплаты. Мы не получаем и не храним данные вашей карты — при оплате картой их обрабатывает непосредственно платёжная организация PayTR.
• Содержимое приглашения: имена пары и семей, дата, время, место и адрес, контактные номера, заметки и загруженные вами фотографии.
• Переписка: сообщения через форму обратной связи, e-mail или WhatsApp, запросы на правки.
Для гостей (заполняющих форму RSVP):
• Имя, ответ об участии, количество человек и, по желанию, телефон и комментарий.
Для всех посетителей:
• Данные безопасности: IP-адрес, дата и время, сведения о браузере и журналы безопасности (например, неудачные попытки входа).

3. Цели обработки
• Заключение и исполнение договора заказа: подготовка приглашения, работа с правками, публикация и передача вам.
• Получение оплаты и выполнение бухгалтерских и налоговых обязанностей.
• Отправка уведомлений по заказу на e-mail (заказ, черновик, одобрение, публикация, сброс пароля).
• Сбор ответов гостей (RSVP) и предоставление их владельцу приглашения.
• Ответы на запросы и жалобы.
• Обеспечение информационной безопасности, предотвращение злоупотреблений и выполнение требований закона.
Ваши данные не используются для рассылки рекламных сообщений.

4. Правовые основания
Данные обрабатываются на основании ст. 5/2 KVKK: (c) необходимость для заключения или исполнения договора, (ç) выполнение наших юридических обязанностей (например, обязанности хранения по Налоговому процессуальному кодексу № 213, Законам № 6563 и № 5651), (e) установление, осуществление или защита права и (f) наши законные интересы при условии, что не нарушаются ваши основные права и свободы.
Имена, фотографии, адрес и телефоны, которые вы решили разместить в приглашении, вы делаете общедоступными, понимая, что приглашение может увидеть любой, у кого есть ссылка (ст. 5/2-d). Если вы используете данные или фотографии других людей (например, членов семьи), вы обязаны уведомить их и получить необходимое согласие.

5. Передача данных
Ваши персональные данные могут передаваться только в указанных выше целях:
• платёжной организации PayTR Ödeme ve Elektronik Para Kuruluşu A.Ş. — при оплате картой;
• хостинг-провайдеру сайта и сервису отправки e-mail;
• уполномоченным государственным органам и судам — по их запросу.
Карта с местом проведения загружается из сервиса Google Maps, только если посетитель сам решит её открыть; в этом случае его IP-адрес обрабатывается Google. Если вы решите связаться с нами через WhatsApp, сообщения передаются через инфраструктуру WhatsApp (Meta). Поскольку серверы этих поставщиков могут находиться за рубежом, такие передачи осуществляются в соответствии со ст. 9 KVKK.

6. Способ сбора
Данные собираются в электронном виде через формы регистрации, заказа, данных приглашения и RSVP, форму обратной связи, переписку по e-mail и в WhatsApp, а также частично автоматически (например, журналы безопасности).

7. Срок хранения
Данные аккаунта и заказов хранятся в течение действия договора и далее в течение сроков давности и хранения, установленных законом (до 10 лет для коммерческих книг и документов). Содержимое приглашения и ответы RSVP удаляются или обезличиваются после снятия приглашения с публикации и удаления из аккаунта либо по вашему запросу — за исключением данных, которые мы обязаны хранить по закону. Журналы безопасности хранятся в течение предусмотренного законом срока.

8. Ваши права (ст. 11 KVKK)
Вы вправе узнать, обрабатываются ли ваши данные; запросить сведения об обработке; узнать её цель и соответствие использования этой цели; знать третьих лиц в Турции или за рубежом, которым данные переданы; потребовать исправления неполных или неточных данных; потребовать удаления или уничтожения данных по ст. 7 KVKK; потребовать уведомления об этом третьих лиц; возразить против результата, неблагоприятного для вас и полученного исключительно автоматизированным анализом; потребовать возмещения ущерба от незаконной обработки.

9. Как подать запрос
Запрос с данными, позволяющими подтвердить вашу личность, можно направить на e-mail {{eposta}} или письменно по адресу {{adres}} в соответствии с Положением о порядке обращения к ответственному за обработку данных. Запрос рассматривается бесплатно в срок не более 30 дней; если исполнение требует дополнительных затрат, может взиматься плата по тарифу, установленному Советом.""")

# ---------------------------------------------------------------- Gizlilik
PAGES[('privacy', 'tr')] = ('Gizlilik Politikası', f"""Bu politika, {{site}} adresindeki dijital davetiye hizmetini kullanırken bilgilerinizin nasıl korunduğunu özetler. Kişisel verilerin işlenmesine ilişkin ayrıntılı bilgi KVKK Aydınlatma Metni’nde yer alır.

1. Kim olduğumuz
{TR_IDENT}

2. Hangi bilgileri topluyoruz
Hesap ve sipariş için gerekli bilgileri (ad soyad, e-posta, telefon, sipariş ayrıntıları), davetiyenizde yayınlanmasını istediğiniz içerikleri (isimler, tarih, mekân, fotoğraflar), davetlilerinizin LCV yanıtlarını ve güvenlik için gerekli teknik kayıtları (IP adresi, tarih-saat) topluyoruz. Kart bilgileriniz bize ulaşmaz; kartlı ödemeler PayTR’ın güvenli ödeme sayfasında gerçekleşir.

3. Bilgileri nasıl kullanıyoruz
Bilgilerinizi yalnızca siparişinizi hazırlamak, davetiyenizi yayınlamak, sizinle sipariş hakkında iletişim kurmak, ödemeyi almak ve yasal yükümlülüklerimizi yerine getirmek için kullanırız. Bilgilerinizi satmayız, kiralamayız ve reklam amacıyla üçüncü kişilerle paylaşmayız. Sitede reklam veya izleme amaçlı analiz aracı kullanılmaz.

4. Davetiyenin görünürlüğü
Yayınlanan davetiye, bağlantısına sahip herkes tarafından görüntülenebilir; arama motorlarında dizine eklenmemesi için gerekli işaretler kullanılır. Bağlantıyı kimlerle paylaşacağınıza siz karar verirsiniz. Davetiyeyi istediğiniz zaman yayından kaldırmamızı talep edebilirsiniz.

5. LCV yanıtları
Davetlilerinizin LCV formunda verdiği bilgiler yalnızca sizin (davetiye sahibinin) panelinizde görüntülenir ve dışa aktarılabilir. Bu bilgileri yalnızca etkinlik organizasyonu için kullanmanızı rica ederiz.

6. Güvenlik
Bağlantılar HTTPS ile şifrelenir, şifreler geri döndürülemez biçimde saklanır, ödeme sağlayıcısı anahtarları şifreli tutulur, yönetim işlemleri kayıt altına alınır ve hatalı giriş denemeleri sınırlandırılır. Hiçbir sistem kusursuz değildir; şüpheli bir durum fark ederseniz lütfen bize bildirin.

7. Çerezler
Sitede yalnızca hizmetin çalışması için zorunlu çerezler kullanılır. Ayrıntılar Çerez Politikası’ndadır.

8. Değişiklikler ve iletişim
Bu politika güncellenebilir; güncel sürüm her zaman bu sayfada yayımlanır. Sorularınız için {{eposta}} adresine yazabilir veya {{telefon}} numarasından bize ulaşabilirsiniz.""")

PAGES[('privacy', 'en')] = ('Privacy Policy', f"""{EN_NOTE}

This policy summarises how your information is protected when you use the digital invitation service at {{site}}. Detailed information on the processing of personal data is in the Personal Data Protection Notice (KVKK).

1. Who we are
{EN_IDENT}

2. What we collect
We collect the information needed for your account and order (name, e-mail, phone, order details), the content you want published on your invitation (names, date, venue, photos), your guests’ RSVP answers and the technical records needed for security (IP address, date and time). Your card details never reach us; card payments take place on PayTR’s secure payment page.

3. How we use it
We use your information only to prepare your order, publish your invitation, contact you about your order, collect payment and meet our legal obligations. We do not sell or rent your information or share it with third parties for advertising. No advertising or tracking analytics tools are used on the site.

4. Visibility of the invitation
A published invitation can be viewed by anyone who has its link; it is marked so that search engines do not index it. You decide whom to share the link with. You can ask us to unpublish the invitation at any time.

5. RSVP answers
The information your guests give in the RSVP form is visible only in your (the invitation owner’s) panel and can be exported. Please use it only for organising your event.

6. Security
Connections are encrypted with HTTPS, passwords are stored irreversibly, payment provider keys are kept encrypted, administrative actions are logged and failed login attempts are limited. No system is perfect; if you notice anything suspicious, please let us know.

7. Cookies
Only cookies strictly necessary for the service are used. See the Cookie Policy for details.

8. Changes and contact
This policy may be updated; the current version is always published on this page. For questions, write to {{eposta}} or call {{telefon}}.""")

PAGES[('privacy', 'ru')] = ('Политика конфиденциальности', f"""{RU_NOTE}

Эта политика кратко описывает, как защищаются ваши данные при использовании услуги цифровых приглашений на сайте {{site}}. Подробности об обработке персональных данных приведены в Уведомлении о защите персональных данных (KVKK).

1. Кто мы
{RU_IDENT}

2. Что мы собираем
Мы собираем данные, необходимые для аккаунта и заказа (имя, e-mail, телефон, детали заказа), содержимое, которое вы хотите разместить в приглашении (имена, дата, место, фотографии), ответы гостей RSVP и технические записи для безопасности (IP-адрес, дата и время). Данные вашей карты к нам не попадают: оплата картой проходит на защищённой странице PayTR.

3. Как мы их используем
Мы используем ваши данные только для подготовки заказа, публикации приглашения, связи с вами по заказу, получения оплаты и выполнения требований закона. Мы не продаём и не сдаём ваши данные в аренду и не передаём их третьим лицам для рекламы. На сайте нет рекламных и отслеживающих аналитических инструментов.

4. Видимость приглашения
Опубликованное приглашение может увидеть любой, у кого есть ссылка; оно помечено так, чтобы поисковые системы его не индексировали. Вы сами решаете, кому отправить ссылку. Вы можете в любой момент попросить снять приглашение с публикации.

5. Ответы RSVP
Данные, которые гости указывают в форме RSVP, видны только в вашей панели (владельца приглашения) и могут быть выгружены. Просим использовать их только для организации мероприятия.

6. Безопасность
Соединение шифруется по HTTPS, пароли хранятся в необратимом виде, ключи платёжной системы — в зашифрованном, действия администраторов журналируются, число неудачных попыток входа ограничено. Ни одна система не идеальна — если заметите что-то подозрительное, сообщите нам.

7. Cookie
Используются только cookie, строго необходимые для работы сервиса. Подробнее — в Политике cookie.

8. Изменения и контакты
Политика может обновляться; актуальная версия всегда публикуется на этой странице. Вопросы можно направить на {{eposta}} или по телефону {{telefon}}.""")

# ---------------------------------------------------------------- Mesafeli satış
PAGES[('terms', 'tr')] = ('Mesafeli Satış Sözleşmesi ve Kullanım Koşulları', f"""Bu sözleşme, 6502 sayılı Tüketicinin Korunması Hakkında Kanun ve Mesafeli Sözleşmeler Yönetmeliği uyarınca, aşağıda bilgileri yer alan Satıcı ile {{site}} üzerinden sipariş veren Alıcı arasında, siparişin onaylanmasıyla elektronik ortamda kurulur.

1. Taraflar
SATICI
{TR_IDENT}
ALICI: Sipariş sırasında ad soyad, e-posta ve telefon bilgileri alınan, Sitede hesap sahibi kişi.

2. Sözleşmenin konusu
Alıcı’nın seçtiği tema ve pakete göre, Alıcı’nın ilettiği bilgilerle kişiselleştirilmiş dijital (çevrim içi) davetiye hazırlanması, Alıcı’nın onayına sunulması, onay sonrası çevrim içi olarak yayınlanması ve paket kapsamındaki ek hizmetlerin (ör. LCV yönetimi, davetli grupları) sunulmasıdır. Basılı ürün veya fiziksel teslimat yoktur.

3. Fiyat ve ödeme
Hizmetin tema, paket, ek hizmetler ve vergiler dâhil toplam bedeli, ödeme adımında Alıcı’ya gösterilir ve sipariş anında sabitlenir; sonraki fiyat değişiklikleri verilmiş siparişi etkilemez. Ödeme, Sitede o an sunulan yöntemle yapılır: kartla ödeme açık olduğunda PayTR güvenli ödeme altyapısı üzerinden; kartla ödeme kapalı olduğunda Alıcı’nın WhatsApp üzerinden talep etmesi üzerine Satıcı’nın ilettiği banka havalesi/EFT bilgileriyle. Ödeme, Satıcı tarafından teyit edildiğinde sipariş işleme alınır.

4. İfa ve teslim
• Alıcı, davetiye bilgilerini Sitedeki form aracılığıyla iletir. Bilgilerin doğru, eksiksiz ve hukuka uygun olmasından Alıcı sorumludur.
• Satıcı, taslak davetiyeyi, bilgilerin eksiksiz iletilmesinden ve ödemenin teyidinden itibaren 24 saat içinde Alıcı’nın paneline gönderir ve e-posta ile bildirir.
• Alıcı, paketteki revizyon hakkı sayısı kadar düzeltme isteyebilir. Ek revizyonlar ayrıca ücretlendirilebilir.
• Alıcı’nın onayı ve ödemenin teyidiyle davetiye yayına alınır; bağlantısı Alıcı’ya e-posta ile ve talep edilirse WhatsApp üzerinden iletilir. Teslim, bağlantının Alıcı’ya iletilmesiyle gerçekleşmiş sayılır.
• Davetiye, paket açıklamasında belirtilen süre boyunca yayında tutulur. Süre sonunda veya Alıcı’nın talebiyle yayından kaldırılabilir.

5. Cayma hakkı
Alıcı, sözleşmenin kurulduğu tarihten itibaren 14 gün içinde herhangi bir gerekçe göstermeden ve cezai şart ödemeden cayma hakkına sahiptir. Cayma bildirimi {{eposta}} adresine e-posta ile veya {{adres}} adresine yazılı olarak yapılabilir.
Ancak Mesafeli Sözleşmeler Yönetmeliği m.15 uyarınca:
• Tüketicinin istekleri veya kişisel ihtiyaçları doğrultusunda hazırlanan mallara/hizmetlere ilişkin sözleşmelerde (m.15/1-ç),
• Elektronik ortamda anında ifa edilen hizmetler ve tüketiciye anında teslim edilen gayrimaddi mallara ilişkin sözleşmelerde (m.15/1-ğ),
• Cayma hakkı süresi sona ermeden önce, tüketicinin onayı ile ifasına başlanan hizmetlere ilişkin sözleşmelerde (m.15/1-h)
cayma hakkı kullanılamaz.
Bu çerçevede, Alıcı’nın davetiye bilgilerini göndermesiyle ve Satıcı’nın kişiselleştirme çalışmasına başlamasıyla, Alıcı hizmetin ifasına onay vermiş sayılır ve bu tarihten sonra cayma hakkı kullanılamaz. Bilgiler gönderilmeden ve çalışmaya başlanmadan önce yapılan cayma bildirimlerinde, ödenen bedel bildirimin Satıcı’ya ulaşmasından itibaren 14 gün içinde, ödemede kullanılan yönteme uygun şekilde iade edilir.

6. Alıcı’nın yükümlülükleri
Alıcı, davetiyede kullandığı isim, fotoğraf, metin ve diğer içerikleri kullanma hakkına sahip olduğunu, üçüncü kişilerin kişilik ve fikrî mülkiyet haklarını ihlal etmediğini kabul eder. Hukuka veya genel ahlaka aykırı içerikli davetiyeler hazırlanmaz veya yayından kaldırılabilir. Alıcı hesap bilgilerinin gizliliğinden sorumludur.

7. Fikrî mülkiyet
Tema tasarımları, animasyonlar, videolar, yazı tipi seçimleri ve yazılım Satıcı’ya veya lisans verenlerine aittir. Alıcı’ya yalnızca kendi davetiyesini kişisel amaçla kullanma ve paylaşma hakkı tanınır; tasarımlar kopyalanamaz, çoğaltılamaz veya ticari amaçla kullanılamaz.

8. Sorumluluğun sınırı
Satıcı, hizmetin kesintisiz sunulması için makul özeni gösterir. Alıcı’nın verdiği bilgilerin hatalı olmasından, Alıcı’nın veya davetlilerin cihaz ve internet bağlantısından, mücbir sebeplerden ve üçüncü taraf hizmetlerinin (ör. harita, WhatsApp, e-posta sağlayıcıları) kesintilerinden kaynaklanan aksaklıklardan sorumlu tutulamaz.

9. Uyuşmazlıkların çözümü
Bu sözleşmeden doğan uyuşmazlıklarda, Ticaret Bakanlığı’nca her yıl ilan edilen parasal sınırlar dâhilinde Alıcı’nın veya Satıcı’nın yerleşim yerindeki Tüketici Hakem Heyetleri, bu sınırları aşan durumlarda Tüketici Mahkemeleri yetkilidir. Şikâyetler ayrıca Tüketici Bilgi Sistemi (E-Devlet) üzerinden iletilebilir.

10. Yürürlük
Alıcı, siparişi vermeden önce bu sözleşmeyi ve ön bilgileri okuduğunu, anladığını ve elektronik ortamda onayladığını kabul eder. Satıcı’nın kayıtları (sipariş anlık görüntüsü, ödeme ve işlem kayıtları) uyuşmazlıklarda HMK m.193 kapsamında delil teşkil eder.""")

PAGES[('terms', 'en')] = ('Distance Sales Agreement and Terms of Use', f"""{EN_NOTE}

This agreement is concluded electronically, upon confirmation of the order, between the Seller identified below and the Buyer placing an order via {{site}}, under the Turkish Consumer Protection Law No. 6502 and the Distance Contracts Regulation.

1. Parties
SELLER
{EN_IDENT}
BUYER: The account holder on the Site whose name, e-mail and phone are collected during the order.

2. Subject
Preparing a personalised digital (online) invitation in the theme and package chosen by the Buyer using information provided by the Buyer, submitting it for the Buyer’s approval, publishing it online after approval and providing the add-on services included in the package (e.g. RSVP management, guest groups). There is no printed product or physical delivery.

3. Price and payment
The total price, including theme, package, add-ons and taxes, is shown to the Buyer at the payment step and fixed at the time of order; later price changes do not affect a placed order. Payment is made by the method offered on the Site at that time: through PayTR’s secure payment infrastructure when card payment is enabled; when card payment is disabled, by bank transfer/EFT using the details the Seller sends upon the Buyer’s request via WhatsApp. The order is processed once the Seller confirms the payment.

4. Performance and delivery
• The Buyer provides the invitation details through the form on the Site and is responsible for their accuracy, completeness and lawfulness.
• The Seller sends the draft invitation to the Buyer’s panel within 24 hours of the details being fully provided and the payment being confirmed and notifies the Buyer by e-mail.
• The Buyer may request as many revisions as the package includes. Additional revisions may be charged separately.
• Upon the Buyer’s approval and confirmation of payment, the invitation is published and its link is sent to the Buyer by e-mail and, on request, via WhatsApp. Delivery is deemed complete when the link is sent.
• The invitation stays online for the period stated in the package description. It may be unpublished at the end of that period or at the Buyer’s request.

5. Right of withdrawal
The Buyer may withdraw within 14 days from the conclusion of the agreement without giving any reason and without penalty, by notifying {{eposta}} by e-mail or {{adres}} in writing.
However, under Art. 15 of the Distance Contracts Regulation, the right of withdrawal does not apply to:
• goods/services prepared in line with the consumer’s requests or personal needs (Art. 15/1-ç),
• services performed instantly in electronic form and intangible goods delivered instantly (Art. 15/1-ğ),
• services whose performance started with the consumer’s approval before the withdrawal period ended (Art. 15/1-h).
Accordingly, once the Buyer submits the invitation details and the Seller starts personalisation work, the Buyer is deemed to have approved performance and can no longer withdraw. For withdrawals notified before the details are submitted and work has started, the amount paid is refunded within 14 days of the notice reaching the Seller, using a method appropriate to the original payment.

6. Buyer’s obligations
The Buyer confirms that they have the right to use the names, photos, texts and other content on the invitation and that this does not infringe third parties’ personality or intellectual property rights. Invitations with unlawful or immoral content are not prepared or may be removed. The Buyer is responsible for keeping their account details confidential.

7. Intellectual property
Theme designs, animations, videos, typography choices and software belong to the Seller or its licensors. The Buyer is granted only the right to use and share their own invitation for personal purposes; designs may not be copied, reproduced or used commercially.

8. Limitation of liability
The Seller takes reasonable care to provide the service without interruption. The Seller is not liable for problems arising from incorrect information provided by the Buyer, the devices or internet connections of the Buyer or guests, force majeure, or outages of third-party services (e.g. maps, WhatsApp, e-mail providers).

9. Disputes
Consumer Arbitration Committees at the Buyer’s or Seller’s place of residence have jurisdiction within the monetary limits announced annually by the Ministry of Trade, and Consumer Courts above those limits. Complaints may also be filed via the Consumer Information System (e-Government).

10. Effect
The Buyer confirms having read, understood and electronically approved this agreement and the preliminary information before placing the order. The Seller’s records (order snapshot, payment and activity logs) constitute evidence in disputes under Art. 193 of the Code of Civil Procedure.""")

PAGES[('terms', 'ru')] = ('Договор дистанционной продажи и условия использования', f"""{RU_NOTE}

Настоящий договор заключается в электронной форме при подтверждении заказа между указанным ниже Продавцом и Покупателем, оформляющим заказ на сайте {{site}}, в соответствии с Законом Турции № 6502 «О защите прав потребителей» и Положением о дистанционных договорах.

1. Стороны
ПРОДАВЕЦ
{RU_IDENT}
ПОКУПАТЕЛЬ: владелец аккаунта на Сайте, чьи имя, e-mail и телефон указаны при заказе.

2. Предмет договора
Подготовка персонализированного цифрового (онлайн) приглашения в выбранной Покупателем теме и пакете на основе предоставленных им данных, передача его на одобрение Покупателю, онлайн-публикация после одобрения и предоставление входящих в пакет дополнительных услуг (например, управление RSVP, группы гостей). Печатной продукции и физической доставки нет.

3. Цена и оплата
Итоговая стоимость с учётом темы, пакета, дополнений и налогов показывается Покупателю на шаге оплаты и фиксируется в момент заказа; последующие изменения цен не влияют на оформленный заказ. Оплата производится способом, доступным на Сайте в данный момент: через защищённую платёжную систему PayTR, если оплата картой включена; если оплата картой отключена — банковским переводом/EFT по реквизитам, которые Продавец направляет по запросу Покупателя в WhatsApp. Заказ берётся в работу после подтверждения оплаты Продавцом.

4. Исполнение и передача
• Покупатель передаёт данные приглашения через форму на Сайте и отвечает за их точность, полноту и законность.
• Продавец направляет черновик приглашения в панель Покупателя в течение 24 часов после полной передачи данных и подтверждения оплаты и уведомляет по e-mail.
• Покупатель может запросить столько правок, сколько предусмотрено пакетом. Дополнительные правки могут оплачиваться отдельно.
• После одобрения Покупателем и подтверждения оплаты приглашение публикуется, а ссылка отправляется Покупателю по e-mail и, по запросу, в WhatsApp. Передача считается состоявшейся с момента отправки ссылки.
• Приглашение остаётся опубликованным в течение срока, указанного в описании пакета. По его истечении или по просьбе Покупателя оно может быть снято с публикации.

5. Право на отказ
Покупатель вправе отказаться от договора в течение 14 дней с момента его заключения без объяснения причин и без штрафа, направив уведомление на {{eposta}} или письменно по адресу {{adres}}.
Однако согласно ст. 15 Положения о дистанционных договорах право на отказ не применяется к:
• товарам/услугам, изготовленным по запросу или личным потребностям потребителя (ст. 15/1-ç);
• услугам, мгновенно оказываемым в электронной форме, и мгновенно передаваемым нематериальным товарам (ст. 15/1-ğ);
• услугам, исполнение которых начато с согласия потребителя до истечения срока отказа (ст. 15/1-h).
Соответственно, после того как Покупатель отправил данные приглашения и Продавец начал работу по персонализации, Покупатель считается согласившимся на исполнение и право на отказ больше не применяется. При отказе, заявленном до отправки данных и начала работы, уплаченная сумма возвращается в течение 14 дней с момента получения уведомления Продавцом способом, соответствующим способу оплаты.

6. Обязанности Покупателя
Покупатель подтверждает, что имеет право использовать имена, фотографии, тексты и иное содержимое приглашения и что это не нарушает личных и интеллектуальных прав третьих лиц. Приглашения с незаконным или аморальным содержимым не изготавливаются либо могут быть сняты с публикации. Покупатель отвечает за конфиденциальность данных своего аккаунта.

7. Интеллектуальная собственность
Дизайн тем, анимация, видео, типографика и программное обеспечение принадлежат Продавцу или его лицензиарам. Покупателю предоставляется лишь право использовать и распространять своё приглашение в личных целях; копирование, воспроизведение и коммерческое использование дизайнов запрещены.

8. Ограничение ответственности
Продавец прилагает разумные усилия для бесперебойной работы сервиса и не несёт ответственности за сбои, вызванные неверными данными Покупателя, устройствами и интернет-подключением Покупателя или гостей, форс-мажором или перебоями сторонних сервисов (карты, WhatsApp, почтовые сервисы).

9. Разрешение споров
Споры рассматриваются комиссиями по защите прав потребителей (Tüketici Hakem Heyeti) по месту жительства Покупателя или Продавца в пределах сумм, ежегодно объявляемых Министерством торговли, а свыше этих сумм — потребительскими судами. Жалобы также можно подать через Систему информации для потребителей (E-Devlet).

10. Вступление в силу
Покупатель подтверждает, что до оформления заказа прочитал, понял и в электронной форме принял настоящий договор и предварительную информацию. Записи Продавца (снимок заказа, журналы платежей и действий) являются доказательством в спорах согласно ст. 193 Гражданского процессуального кодекса Турции.""")

# ---------------------------------------------------------------- Çerez
PAGES[('cookies', 'tr')] = ('Çerez Politikası', f"""Bu politika, {{site}} adresinde hangi çerezlerin ve tarayıcı depolama alanlarının kullanıldığını açıklar.

1. Kullandığımız çerezler
Sitede yalnızca hizmetin çalışması için zorunlu olan birinci taraf çerezler kullanılır. Reklam, profilleme veya izleme amaçlı çerez ya da analiz aracı kullanılmaz; bu nedenle ayrıca açık rızanız istenmez.

• ikz_sid — Oturum çerezi. Giriş yapmanızı, sepet/sipariş adımlarını ve form güvenliğini (CSRF koruması) sağlar. Tarayıcı kapatıldığında veya oturum sona erdiğinde silinir. HttpOnly, SameSite=Lax; HTTPS’te Secure.
• rsvp_[davetiye] — LCV formunu dolduran davetlinin, yanıtını daha sonra aynı cihazdan düzenleyebilmesi için kullanılır. Yalnızca ilgili davetiye sayfasında geçerlidir, en fazla 400 gün saklanır ve kişisel bilgi içermez (rastgele bir anahtar tutar).

2. Tarayıcı depolama alanı
Uzun formları doldururken yazdıklarınızın sayfa yenilendiğinde kaybolmaması için tarayıcınızın oturum depolama alanı (sessionStorage) geçici olarak kullanılır. Bu veriler sunucumuza gönderilmez ve sekmeyi kapattığınızda silinir.

3. Üçüncü taraf içerikler
Davetiyedeki harita, siz “haritayı göster” seçeneğine dokunana kadar yüklenmez. Haritayı açtığınızda Google haritalar hizmeti kendi çerezlerini kullanabilir; bu çerezler Google’ın gizlilik politikasına tabidir. WhatsApp veya arama düğmeleri yalnızca dokunduğunuzda ilgili uygulamayı açar.

4. Çerezleri yönetme
Çerezleri tarayıcınızın ayarlarından silebilir veya engelleyebilirsiniz. Zorunlu çerezleri engellemeniz hâlinde giriş yapma, sipariş verme ve LCV yanıtını düzenleme gibi işlevler çalışmayabilir.

5. İletişim
Sorularınız için {{eposta}} adresine yazabilirsiniz.""")

PAGES[('cookies', 'en')] = ('Cookie Policy', f"""{EN_NOTE}

This policy explains which cookies and browser storage are used at {{site}}.

1. Cookies we use
Only first-party cookies strictly necessary for the service are used. No advertising, profiling or tracking cookies or analytics tools are used, so no separate consent is requested.

• ikz_sid — Session cookie. Keeps you signed in, keeps the order steps and protects forms (CSRF protection). Deleted when the browser is closed or the session ends. HttpOnly, SameSite=Lax; Secure over HTTPS.
• rsvp_[invitation] — Lets a guest who filled in the RSVP form edit the answer later from the same device. Valid only on that invitation page, kept for at most 400 days and contains no personal data (it holds a random key).

2. Browser storage
While you fill in long forms, your browser’s session storage (sessionStorage) is used temporarily so that what you typed is not lost if the page reloads. This data is not sent to our server and is deleted when you close the tab.

3. Third-party content
The map on an invitation is not loaded until you tap “show map”. When you open it, Google Maps may use its own cookies, which are subject to Google’s privacy policy. The WhatsApp and call buttons only open the relevant app when you tap them.

4. Managing cookies
You can delete or block cookies in your browser settings. If you block necessary cookies, functions such as signing in, ordering and editing an RSVP answer may not work.

5. Contact
For questions, write to {{eposta}}.""")

PAGES[('cookies', 'ru')] = ('Политика cookie', f"""{RU_NOTE}

Эта политика описывает, какие cookie и хранилища браузера используются на сайте {{site}}.

1. Какие cookie мы используем
Используются только собственные cookie, строго необходимые для работы сервиса. Рекламные, профилирующие и отслеживающие cookie и инструменты аналитики не применяются, поэтому отдельное согласие не запрашивается.

• ikz_sid — сессионный cookie. Сохраняет вход в аккаунт, шаги оформления заказа и защищает формы (защита CSRF). Удаляется при закрытии браузера или окончании сессии. HttpOnly, SameSite=Lax; Secure при HTTPS.
• rsvp_[приглашение] — позволяет гостю, заполнившему форму RSVP, позже изменить ответ с того же устройства. Действует только на странице этого приглашения, хранится не более 400 дней и не содержит персональных данных (только случайный ключ).

2. Хранилище браузера
При заполнении длинных форм временно используется сессионное хранилище браузера (sessionStorage), чтобы введённое не потерялось при перезагрузке страницы. Эти данные не отправляются на наш сервер и удаляются при закрытии вкладки.

3. Сторонний контент
Карта в приглашении не загружается, пока вы не нажмёте «показать карту». При её открытии Google Maps может использовать собственные cookie в соответствии с политикой конфиденциальности Google. Кнопки WhatsApp и звонка лишь открывают соответствующее приложение по нажатию.

4. Управление cookie
Cookie можно удалить или заблокировать в настройках браузера. При блокировке необходимых cookie вход, оформление заказа и изменение ответа RSVP могут не работать.

5. Контакты
Вопросы можно направить на {{eposta}}.""")


def sql_str(s: str) -> str:
    s = s.replace('\\', '\\\\').replace("'", "\\'").replace('\r', '').replace('\n', '\\n')
    return "'" + s + "'"


def main():
    lines = [
        '-- İkimizden 002: yasal metin şablonları (TR/EN/RU), iletişim bilgileri, PayTR kapalı.',
        '-- tools/legal/build_legal.py ile üretilir; elle düzenlemeyin.',
        '-- Mevcut metinlerin ve dolu ayarların üzerine yazmaz (INSERT IGNORE / boşsa doldur).',
    ]
    for (k, lang), (title, body) in PAGES.items():
        assert '\n' not in sql_str(body)
        lines.append(f"INSERT IGNORE INTO pages (k, lang, title, body, updated_at) VALUES ('{k}', '{lang}', {sql_str(title)}, {sql_str(body.strip())}, UTC_TIMESTAMP());")
    for key, val in [('company.email', 'admin@ikimizden.tr'), ('company.phone', '+90 542 116 32 32'),
                     ('company.whatsapp', '+905421163232'), ('mail.admin_notify', 'admin@ikimizden.tr')]:
        lines.append(f"INSERT INTO settings (k, v, updated_at) VALUES ('{key}', '{val}', UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE v = IF(v IS NULL OR v = '', VALUES(v), v);")
    lines.append("UPDATE packages SET delivery_days = 1;")
    lines.append("INSERT INTO settings (k, v, updated_at) VALUES ('paytr.enabled', '0', UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE v = '0';")
    OUT.write_text('\n'.join(lines) + '\n', encoding='utf-8')
    print('yazıldı:', OUT, len(PAGES), 'sayfa')


if __name__ == '__main__':
    main()
