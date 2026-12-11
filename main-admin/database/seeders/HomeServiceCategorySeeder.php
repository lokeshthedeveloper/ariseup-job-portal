<?php

namespace Database\Seeders;

use App\Models\ServiceCategory;
use Illuminate\Database\Seeder;

class HomeServiceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            [
                'slug' => 'construction-repair',
                'name_en' => 'Construction & Repair',
                'name_hi' => 'निर्माण और मरम्मत',
                'description_en' => 'Skilled masons, plumbers, electricians, carpenters, and painters for home fixes.',
                'description_hi' => 'घर की मरम्मत के लिए कुशल राजमिस्त्री, प्लंबर, इलेक्ट्रीशियन, बढ़ई और पेंटर।',
                'icon' => 'hammer',
                'children' => [
                    ['slug' => 'mason-mistri', 'name_en' => 'Mason / Mistri', 'name_hi' => 'राजमिस्त्री'],
                    ['slug' => 'plumber-pipework', 'name_en' => 'Plumber', 'name_hi' => 'प्लंबर'],
                    ['slug' => 'electrician-wiring', 'name_en' => 'Electrician', 'name_hi' => 'इलेक्ट्रीशियन'],
                    ['slug' => 'carpenter-woodwork', 'name_en' => 'Carpenter', 'name_hi' => 'बढ़ई'],
                    ['slug' => 'painter-polish', 'name_en' => 'Painter', 'name_hi' => 'पेंटर'],
                ],
            ],
            [
                'slug' => 'cleaning-waste-management',
                'name_en' => 'Cleaning & Waste Management',
                'name_hi' => 'सफाई और कचरा प्रबंधन',
                'description_en' => 'Deep home cleaning, kitchen/bathroom sanitization, and tank cleaning.',
                'description_hi' => 'घर की डीप क्लीनिंग, बाथरूम सफाई और पानी की टंकी की सफाई।',
                'icon' => 'sparkles',
                'children' => [
                    ['slug' => 'deep-home-cleaning', 'name_en' => 'Home Cleaning', 'name_hi' => 'घर की सफाई'],
                    ['slug' => 'water-tank-cleaning', 'name_en' => 'Water Tank Cleaning', 'name_hi' => 'टैंक सफाई'],
                ],
            ],
            [
                'slug' => 'home-setup-interior',
                'name_en' => 'Home Setup & Interior',
                'name_hi' => 'होम सेटअप और इंटीरियर',
                'description_en' => 'Modular kitchen assembly, false ceiling, tiles, and shifting support.',
                'description_hi' => 'मॉड्यूलर किचन, टाइल वर्क, फॉल सीलिंग और शिफ्टिंग सेवाएं।',
                'icon' => 'home',
                'children' => [
                    ['slug' => 'modular-kitchen-setup', 'name_en' => 'Modular Kitchen Setup', 'name_hi' => 'मॉड्यूलर किचन सेटअप'],
                    ['slug' => 'packers-movers-help', 'name_en' => 'Home Shifting Helper', 'name_hi' => 'सामान शिफ्टिंग सहायक'],
                ],
            ],
            [
                'slug' => 'appliances-electronics',
                'name_en' => 'Appliances & Electronics',
                'name_hi' => 'उपकरण और इलेक्ट्रॉनिक्स',
                'description_en' => 'AC servicing, washing machine, refrigerator, RO purifier, and geyser repair.',
                'description_hi' => 'एसी सर्विस, फ्रिज, वॉशिंग मशीन, आरओ और गीजर रिपेयर।',
                'icon' => 'cpu',
                'children' => [
                    ['slug' => 'ac-service-repair', 'name_en' => 'AC Service & Repair', 'name_hi' => 'एसी सर्विस और रिपेयर'],
                    ['slug' => 'ro-geyser-service', 'name_en' => 'RO & Geyser Repair', 'name_hi' => 'आरओ और गीजर रिपेयर'],
                ],
            ],
            [
                'slug' => 'outdoor-utility',
                'name_en' => 'Outdoor & Utility',
                'name_hi' => 'आउटडोर और यूटिलिटी',
                'description_en' => 'Gardeners, daily drivers, security guards, and outdoor maintenance.',
                'description_hi' => 'माली, ड्राइवर, सुरक्षा गार्ड और बाहरी रखरखाव।',
                'icon' => 'truck',
                'children' => [
                    ['slug' => 'gardener-mali', 'name_en' => 'Gardener / Mali', 'name_hi' => 'माली सेवा'],
                    ['slug' => 'personal-driver', 'name_en' => 'Driver', 'name_hi' => 'ड्राइवर'],
                    ['slug' => 'security-guard', 'name_en' => 'Security Guard', 'name_hi' => 'सुरक्षा गार्ड'],
                ],
            ],
            [
                'slug' => 'renovation-specialized-work',
                'name_en' => 'Renovation & Specialized Work',
                'name_hi' => 'नवीनीकरण और विशेष कार्य',
                'description_en' => 'Roof waterproofing, pest control, welding, and grill fabrication.',
                'description_hi' => 'वॉटरप्रूफिंग, पेस्ट कंट्रोल, वेल्डिंग और ग्रिल फैब्रिकेशन।',
                'icon' => 'wrench',
                'children' => [
                    ['slug' => 'roof-waterproofing', 'name_en' => 'Waterproofing & Pest Control', 'name_hi' => 'वॉटरप्रूफिंग और पेस्ट कंट्रोल'],
                    ['slug' => 'welding-fabrication', 'name_en' => 'Welding & Fabrication', 'name_hi' => 'वेल्डिंग और फैब्रिकेशन'],
                ],
            ],
            [
                'slug' => 'modern-smart-home-services',
                'name_en' => 'Modern & Smart Home Services',
                'name_hi' => 'स्मार्ट होम सेवाएं',
                'description_en' => 'CCTV installation, Wi-Fi router cabling, inverter, and solar maintenance.',
                'description_hi' => 'सीसीटीवी इंस्टॉलेशन, वाई-फाई केबलिंग, इन्वर्टर और सोलर सेवाएं।',
                'icon' => 'wifi',
                'children' => [
                    ['slug' => 'cctv-wifi-install', 'name_en' => 'CCTV & Smart Lock Setup', 'name_hi' => 'सीसीटीवी और स्मार्ट लॉक'],
                    ['slug' => 'inverter-solar-care', 'name_en' => 'Inverter & Solar Tech', 'name_hi' => 'इन्वर्टर और सोलर टेक्नीशियन'],
                ],
            ],
            [
                'slug' => 'personal-household-help',
                'name_en' => 'Personal & Household Help',
                'name_hi' => 'व्यक्तिगत और घरेलू सहायता',
                'description_en' => 'Verified home cooks, maids, elder care companions, and babysitters.',
                'description_hi' => 'सत्यापित रसोइया, घरेलू सहायिका, बुजुर्ग देखभाल और बेबीसिटर।',
                'icon' => 'users',
                'children' => [
                    ['slug' => 'home-cook-rasoiya', 'name_en' => 'Home Cook', 'name_hi' => 'घरेलू रसोइया'],
                    ['slug' => 'elder-child-care', 'name_en' => 'Elder & Child Care', 'name_hi' => 'बुजुर्ग और बाल देखभाल'],
                ],
            ],
        ];

        $order = 10;
        foreach ($groups as $group) {
            $parent = ServiceCategory::updateOrCreate(
                ['slug' => $group['slug']],
                [
                    'parent_id' => null,
                    'name_en' => $group['name_en'],
                    'name_hi' => $group['name_hi'],
                    'description_en' => $group['description_en'],
                    'description_hi' => $group['description_hi'],
                    'icon' => $group['icon'],
                    'is_active' => true,
                    'sort_order' => $order,
                ]
            );
            $order += 10;

            $childOrder = 1;
            foreach ($group['children'] as $child) {
                ServiceCategory::updateOrCreate(
                    ['slug' => $child['slug']],
                    [
                        'parent_id' => $parent->id,
                        'name_en' => $child['name_en'],
                        'name_hi' => $child['name_hi'],
                        'description_en' => null,
                        'description_hi' => null,
                        'icon' => $group['icon'],
                        'is_active' => true,
                        'sort_order' => $childOrder++,
                    ]
                );
            }
        }
    }
}
