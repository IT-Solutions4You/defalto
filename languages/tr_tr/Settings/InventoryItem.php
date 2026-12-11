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
    'LBL_CONVERSIONS' => 'Dönüşümler',
    'LBL_CONVERSIONS_DESCRIPTION' => 'Bir belgeden başka bir belge oluşturulurken kalemlerin nasıl kopyalanacağını ayarlayın. İşlem gizlenebilir. Modal pencere, kullanıcının oluşturmadan önce kalemleri ve yeni belgenin belirtilen alanlarını gözden geçirmesini sağlar.',
    'LBL_CONVERSION' => 'Dönüşüm',
    'LBL_CONVERSION_USE_MODAL' => 'Modal pencerede gözden geçir',
    'LBL_CONVERSION_ITEM_COLUMNS' => 'Düzenlenebilir kalem alanları',
    'LBL_CONVERSION_HEADER_FIELDS' => 'Yeni belgenin alanları',
    'LBL_NO_CONVERSIONS' => 'Kayıtlı dönüşüm yok.',
    'LBL_CONVERSION_MAPPING' => 'Alan eşleme',
    'LBL_CONVERSION_MAPPING_EDIT' => 'Düzenle',
    'LBL_CONVERSION_MAPPING_TITLE' => 'Alan eşleme: %s -> %s',
    'LBL_CONVERSION_MAPPING_DESCRIPTION' => 'Aynı ada sahip alanlar otomatik olarak kopyalanır. Başka bir alanı kopyalamak için satır ekleyin veya alanın yeni belgede boş kalması için "Kopyalanmaz" seçeneğini seçin.',
    'LBL_CONVERSION_MAPPING_TARGET' => 'Hedef: %s',
    'LBL_CONVERSION_MAPPING_SOURCE' => 'Kaynak: %s',
    'LBL_CONVERSION_MAPPING_ADD' => 'Eşleme ekle',
    'LBL_CONVERSION_MAPPING_NOT_COPIED' => 'Kopyalanmaz',
    'LBL_PRODUCT_BLOCK' => 'Ürün bloğu',
    'LBL_PRODUCT_BLOCK_TYPE' => 'Ürün bloğu türü',
    'LBL_PRODUCT_BLOCK_STANDARD' => 'Standart ürün bloğu',
    'LBL_PRODUCT_BLOCK_STANDARD_DESCRIPTION' => 'Kalemler, tüm kalem alanları, indirimler, vergiler ve fiyat listeleriyle birlikte kaydın ayrıntı görünümünde eklenir ve düzenlenir.',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED' => 'Basitleştirilmiş ürün bloğu',
    'LBL_PRODUCT_BLOCK_SIMPLIFIED_DESCRIPTION' => 'Kalemler kaydın düzenleme görünümünde eklenir ve düzenlenir. Yalnızca kalem adı, miktar, birim, fiyat ve toplam gösterilir, ayrıntı görünümü salt okunurdur.',
    'LBL_FIELDS_LOCKED_SIMPLIFIED_BLOCK' => 'Basitleştirilmiş ürün bloğunun sütunları sabittir, bu nedenle etkinken kalemlerin alanları değiştirilemez. Değiştirmek için standart ürün bloğuna geçin.',
    'LBL_DISCOUNTS' => 'İndirimler',
    'LBL_DISCOUNT_FIELDS' => 'Matris alanları',
    'LBL_DISCOUNT_PRODUCT_FIELD' => 'Satırlar – ürün alanı',
    'LBL_DISCOUNT_SERVICE_FIELD' => 'Satırlar – hizmet alanı',
    'LBL_DISCOUNT_ACCOUNT_FIELD' => 'Sütunlar – firma alanı',
    'LBL_DISCOUNT_NO_FIELD' => 'Kullanılmıyor',
    'LBL_DISCOUNT_MODULES' => 'Otomatik indirimli belgeler',
    'LBL_DISCOUNT_MATRIX' => 'İndirim matrisi',
    'LBL_DISCOUNT_MATRIX_LEGEND' => 'Her hücrede:',
    'LBL_DISCOUNT_AUTO' => 'otomatik %',
    'LBL_DISCOUNT_MAX' => 'maks. %',
    'LBL_DISCOUNT_MATRIX_CORNER' => 'Kalem \\ Firma',
    'LBL_DISCOUNT_DEFAULT_ROW' => 'Diğer / varsayılan',
    'LBL_DISCOUNT_DEFAULT_COLUMN' => 'Varsayılan',
    'LBL_DISCOUNT_DEFAULT_BADGE' => 'varsayılan',
    'LBL_DISCOUNT_SKIP_ROW' => 'Uygulama',
    'LBL_DISCOUNT_SKIP_ROW_DESCRIPTION' => 'Bu satırdaki kalemler için otomatik indirim ve limit kontrolü yok',
    'LBL_DISCOUNT_SECTION_OFF' => 'Alan seçilmedi, bu bölüm için otomatik indirimler kullanılmaz.',
    'LBL_DISCOUNT_HELP' => 'Satırlar ve sütunlar seçilen seçim listelerinin değerleridir. Boş değerli veya kendi satırı ya da sütunu olmayan bir ürün, hizmet veya firma varsayılan satırı ya da sütunu kullanır. Boş hücre %0 demektir. Maks. % şimdilik yalnızca kaydedilir, indirim onayı tarafından kullanılacaktır. İndirimler yalnızca yeni kalemler ve değiştirilen ürünler için önerilir, kaydedilmiş belgeler değiştirilmez.',
    'LBL_DISCOUNT_INVALID_REQUEST' => 'Geçersiz indirim ayarları.',
    'LBL_DISCOUNT_DOCUMENT' => 'Belge',
    'LBL_DISCOUNT_LOCKED_STATES' => 'Kilitli durumlar',
    'LBL_DISCOUNT_NO_STATUS_FIELD' => 'Belgenin durum alanı yok.',
    'LBL_DISCOUNT_LOCKED_STATES_HELP' => 'Kilitli bir durumda mevcut kalemlerin otomatik indirimleri yeniden hesaplanmaz: belgede Otomatik indirimleri yeniden hesapla düğmesi bulunmaz ve hesap değişikliği yeniden hesaplama önermez. Yeni kalemler otomatik indirimi almaya devam eder.',
];
$jsLanguageStrings = [
    'JS_CONVERSIONS_SAVED' => 'Dönüşüm ayarları kaydedildi',
    'JS_PRODUCT_BLOCK_SAVED' => 'Ürün bloğu ayarı kaydedildi',
    'JS_DISCOUNTS_SAVED' => 'İndirim ayarları kaydedildi',
    'JS_DISCOUNT_INVALID_PERCENT' => '0 ile 100 arasında bir yüzde girin.',
    'JS_DISCOUNT_MAX_LOWER' => 'Maksimum indirim otomatik indirimden düşük olamaz.',
];
