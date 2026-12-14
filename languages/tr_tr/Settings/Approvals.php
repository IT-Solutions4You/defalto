<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

$languageStrings = [
    'Approvals' => 'Onaylar',
    'LBL_APPROVALS' => 'Onaylar',
    'LBL_APPROVALS_DESCRIPTION' => 'Tekliflerin, siparişlerin ve faturaların gönderilmeden önce onaylanması',
    'LBL_APPROVALS_INTRO' => 'Her modül için hangi belgelerin onay gerektirdiğini, bunları kimin onayladığını ve onaya kadar nelerin kullanılamayacağını ayarlayın.',
    'LBL_MODULE' => 'Modül',
    'LBL_STATUS' => 'Durum',
    'LBL_ACTIVE' => 'Etkin',
    'LBL_INACTIVE' => 'Etkin değil',
    'LBL_EDIT' => 'Düzenle',
    'LBL_SAVE' => 'Kaydet',
    'LBL_CANCEL' => 'İptal',
    'LBL_HOW_IT_WORKS' => 'Nasıl çalışır',
    'LBL_HOW_IT_WORKS_1' => 'Kullanıcı belgeyi hazırlar; belge onaylanana kadar "Onaylanmadı" için seçilen işlemler (örneğin PDF, e-posta, sipariş oluşturma) kullanılamaz.',
    'LBL_HOW_IT_WORKS_2' => 'Belge onayı başlatan bir duruma geçtiğinde kontrol çalışır. Kurala uyuyorsa belge otomatik olarak onaylanır.',
    'LBL_HOW_IT_WORKS_3' => 'Aksi takdirde bir onay talebi oluşturulur ve onaylayanlara e-posta gönderilir. Talebi, belgenin ayrıntılarındaki düğmeyle onaylar veya reddederler.',
    'LBL_HOW_IT_WORKS_4' => 'Onaydan sonra kalemlerin, fiyatların, para biriminin veya iş ortağının değiştirilmesi onayı iptal eder ve belge yeniden kontrol edilir.',
    'LBL_SECTION_BASIC' => 'Temel ayarlar',
    'LBL_RULE_ACTIVE' => 'Bu modül için onay etkin',
    'LBL_VALID_FROM' => 'Şu tarihten itibaren oluşturulan kayıtlara uygulanır',
    'LBL_VALID_FROM_INFO' => 'Daha eski kayıtlar kontrol edilmez; böylece önceden gönderilmiş belgeler eskisi gibi çalışmaya devam eder.',
    'LBL_APPROVERS' => 'Onaylayanlar',
    'LBL_APPROVERS_INFO' => 'Seçilen kullanıcılardan herhangi biri onaylayabilir. Yöneticiler yalnızca seçilmişlerse onaylar.',
    'LBL_NOTIFY' => 'Talepler ve kararlar hakkında e-posta gönder',
    'LBL_SECTION_STATUS' => 'Durum değerleri',
    'LBL_SECTION_STATUS_INFO' => 'Onay, kaydın durumunu izler. Onay gerektiren bir durumda olup geçerli onayı bulunmayan kayıt, kaydedilirken kontrol edilir.',
    'LBL_STATUS_FIELD' => 'Durum alanı',
    'LBL_TRIGGER_VALUES' => 'Onayı başlatan durum',
    'LBL_TRIGGER_VALUES_INFO' => 'Bu durumda otomatik olarak onaylanan kayıt, onay sonrası duruma geçer.',
    'LBL_REQUIRED_VALUES' => 'Onay gerektiren diğer durumlar',
    'LBL_REQUIRED_VALUES_INFO' => 'Örneğin "Gönderildi", "Kabul edildi". Kopyaları, içe aktarmaları ve doğrudan durum değişikliklerini kapsar. Başlatan, bekleme ve onay sonrası durumlar otomatik olarak eklenir.',
    'LBL_PENDING_VALUE' => 'Bekleme sırasındaki durum',
    'LBL_PENDING_VALUE_INFO' => 'Talep oluşturulduğunda ayarlanır.',
    'LBL_APPROVED_VALUE' => 'Onay sonrası durum',
    'LBL_APPROVED_VALUE_INFO' => 'Talep onaylandığında ayarlanır.',
    'LBL_REJECTED_VALUE' => 'Ret sonrası durum',
    'LBL_REJECTED_VALUE_INFO' => 'Talep reddedildiğinde veya geri çekildiğinde ayarlanır; kayıt hazırlık aşamasına döner. Zorunlu.',
    'LBL_KEEP_STATUS' => 'Durumu koru',
    'LBL_SECTION_CHECK' => 'Onay ne zaman gerekir',
    'LBL_CHECK' => 'Kontrol',
    'LBL_CHECK_INFO' => 'Onay gerekmiyorsa kayıt otomatik olarak onaylanır.',
    'LBL_CHECK_ALWAYS' => 'Her zaman',
    'LBL_CHECK_ITEM_DISCOUNT' => 'Limiti aşan kalem indirimi',
    'LBL_ITEM_DISCOUNT_INFO' => 'Bir kalemin indirimi, ürünün fiyat listesindeki fiyatla karşılaştırılır; düşürülmüş birim fiyat ve genel indirim de buna dahildir.',
    'LBL_ITEM_DISCOUNT_LIMITS_INFO' => 'Bir kalemin limiti, indirim matrisindeki hücresinin azami indirimidir (maks. %); daha yüksek indirimli bir istisna veya kampanya bunu yükseltir. Azamisi ve istisnası olmayan bir kalem kontrol edilmez; otomatik indirimleri olmayan modüllerin belgeleri ise hiç kontrol edilmez.',
    'LBL_DISCOUNT_MATRIX_LINK' => 'Limitleri indirim matrisinde ayarlayın',
    'LBL_ZERO_PRICE_INFO' => 'Fiyat listesinde fiyatı olmayan ürünler (fiyat talep üzerine) hiçbir zaman kontrol edilmez.',
    'LBL_SECTION_RESTRICTIONS' => 'Onay aşamalarında kullanılamaz',
    'LBL_SECTION_RESTRICTIONS_INFO' => 'İşaretli işlemler ilgili aşamada hiç kimse (yöneticiler dahil) tarafından kullanılamaz. Kısıtlamalar kaydın ayrıntılarında gösterilir.',
    'LBL_ACTION' => 'İşlem',
    'LBL_ERROR_STATUS_FIELD' => 'Durum alanını seçin.',
    'LBL_ERROR_REJECTED_VALUE' => 'Ret sonrası durumu seçin; bu durum onay gerektirmemelidir.',
    'LBL_INITIAL_VALUE' => 'Yeni kayıt ve kopya durumu',
    'LBL_INITIAL_VALUE_INFO' => 'Yeni kayıt ve kopya bu durumda başlar; oluşturulurken başka durum sunulmaz ve kaydedilmez.',
    'LBL_ANY_STATUS' => 'Herhangi bir durum',
    'LBL_CONVERT_VALUES' => 'Başka belge yalnızca şu durumda oluşturulur',
    'LBL_CONVERT_VALUES_INFO' => 'Onaylanmış kayıt yalnızca bu durumlarda başka bir belgeye (ör. sipariş) dönüştürülebilir. Boş = onaydan hemen sonra.',
    'LBL_SYSTEM_VALUES_INFO' => 'Bekleme durumu ve onay sonrası durum onay süreci tarafından belirlenir; kullanıcılar bunları seçemez. Onay gerektiren durumlar yalnızca belgede ürün olduğunda ayarlanabilir.',
    'LBL_ERROR_INITIAL_VALUE' => 'Yeni kaydın durumu onay gerektirmemelidir.',
    'LBL_ERROR_APPROVERS' => 'En az bir onaylayan seçin.',
];

$jsLanguageStrings = [];
