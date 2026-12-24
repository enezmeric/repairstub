<?php

// Statuses of a new shop. The owner changes them in the panel.
return [
    [
        'stage' => 'received',
        'color' => '#64748b',
        'name' => [
            'en' => 'Received',
            'tr' => 'Teslim alındı',
        ],
        'customer_text' => [
            'en' => 'We have your device and will look at it soon.',
            'tr' => 'Cihazınızı teslim aldık, en kısa sürede inceleyeceğiz.',
        ],
        'message' => [
            'en' => 'Hello {customer}, we received your {device}. Tracking code: {code}. Follow it here: {link} - {shop}',
            'tr' => 'Merhaba {customer}, {device} cihazınızı teslim aldık. Takip kodu: {code}. Buradan izleyebilirsiniz: {link} - {shop}',
        ],
    ],
    [
        'stage' => 'inspecting',
        'color' => '#2563eb',
        'name' => [
            'en' => 'Inspecting',
            'tr' => 'İnceleniyor',
        ],
        'customer_text' => [
            'en' => 'A technician is finding out what is wrong.',
            'tr' => 'Teknisyenimiz arızayı tespit ediyor.',
        ],
        'message' => [
            'en' => 'Hello {customer}, we are inspecting your {device}. Details: {link} - {shop}',
            'tr' => 'Merhaba {customer}, {device} cihazınızı inceliyoruz. Ayrıntılar: {link} - {shop}',
        ],
    ],
    [
        'stage' => 'approval',
        'color' => '#b45309',
        'name' => [
            'en' => 'Waiting for your approval',
            'tr' => 'Onayınız bekleniyor',
        ],
        'customer_text' => [
            'en' => 'Please accept or decline the price so that we can go on.',
            'tr' => 'Devam edebilmemiz için fiyatı onaylayın ya da reddedin.',
        ],
        'message' => [
            'en' => 'Hello {customer}, the price for your {device} is {price}. Please answer here: {link} - {shop}',
            'tr' => 'Merhaba {customer}, {device} cihazınız için fiyat {price}. Lütfen buradan yanıtlayın: {link} - {shop}',
        ],
    ],
    [
        'stage' => 'part',
        'color' => '#7c3aed',
        'name' => [
            'en' => 'Waiting for a part',
            'tr' => 'Parça bekleniyor',
        ],
        'customer_text' => [
            'en' => 'A part is on its way. We will continue when it arrives.',
            'tr' => 'Parça yolda. Gelince işe devam edeceğiz.',
        ],
        'message' => [
            'en' => 'Hello {customer}, we are waiting for a part for your {device}. Details: {link} - {shop}',
            'tr' => 'Merhaba {customer}, {device} cihazınız için parça bekliyoruz. Ayrıntılar: {link} - {shop}',
        ],
    ],
    [
        'stage' => 'repairing',
        'color' => '#0e7490',
        'name' => [
            'en' => 'Being repaired',
            'tr' => 'Onarılıyor',
        ],
        'customer_text' => [
            'en' => 'Your device is on the bench.',
            'tr' => 'Cihazınızın onarımı sürüyor.',
        ],
        'message' => [
            'en' => 'Hello {customer}, we are repairing your {device}. Details: {link} - {shop}',
            'tr' => 'Merhaba {customer}, {device} cihazınızı onarıyoruz. Ayrıntılar: {link} - {shop}',
        ],
    ],
    [
        'stage' => 'ready',
        'color' => '#15803d',
        'name' => [
            'en' => 'Ready for pick-up',
            'tr' => 'Teslime hazır',
        ],
        'customer_text' => [
            'en' => 'Your device is ready. You can pick it up.',
            'tr' => 'Cihazınız hazır, teslim alabilirsiniz.',
        ],
        'message' => [
            'en' => 'Hello {customer}, your {device} is ready for pick-up. {shop}',
            'tr' => 'Merhaba {customer}, {device} cihazınız hazır, teslim alabilirsiniz. {shop}',
        ],
    ],
    [
        'stage' => 'handed_over',
        'color' => '#374151',
        'name' => [
            'en' => 'Handed over',
            'tr' => 'Teslim edildi',
        ],
        'customer_text' => [
            'en' => 'The device has been handed back. Thank you.',
            'tr' => 'Cihaz teslim edildi. Teşekkür ederiz.',
        ],
        'message' => [
            'en' => 'Hello {customer}, thank you for choosing {shop}. Let us know if anything is wrong with your {device}.',
            'tr' => 'Merhaba {customer}, {shop} tercih ettiğiniz için teşekkür ederiz. {device} cihazınızda bir sorun olursa bize yazın.',
        ],
    ],
    [
        'stage' => 'cancelled',
        'color' => '#b91c1c',
        'name' => [
            'en' => 'Cancelled',
            'tr' => 'İptal edildi',
        ],
        'customer_text' => [
            'en' => 'This job was cancelled. Please contact us about your device.',
            'tr' => 'Bu iş iptal edildi. Cihazınız için lütfen bize ulaşın.',
        ],
        'message' => [
            'en' => 'Hello {customer}, the job for your {device} was cancelled. Please contact us. {shop}',
            'tr' => 'Merhaba {customer}, {device} cihazınıza ait iş iptal edildi. Lütfen bize ulaşın. {shop}',
        ],
    ],
];
