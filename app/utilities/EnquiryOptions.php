<?php
// Choices shown in the service page enquiry form (app/views/enquiry-block.php) and
// accepted by app/api/service_enquiry.php. Same keys as leadform.php, so the admin
// list and the CRM rules read them the same way.
return [
    'business_types' => [
        'own_brand_manufacturer' => 'My own brand – I manufacture',
        'own_brand_third_party'  => 'My own brand – made by a third party',
        'retailer_reseller'      => 'Retailer / reseller of other brands',
        'wholesaler_b2b'         => 'Wholesaler / B2B supplier',
        'planning_to_launch'     => 'Planning to launch',
        'service_business'       => 'Service business (real estate, SaaS, technology, salon, etc.)',
    ],
    'budgets' => [
        '50000'       => '₹50,000',
        '1lakh'       => '₹1 Lakh',
        'above_1lakh' => 'Above ₹1 Lakh',
    ],
];
