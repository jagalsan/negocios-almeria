<?php

return [
    'topics' => [
        'agencias-de-marketing' => ['agencias de marketing', 'estrategia, publicidad online, redes sociales y webs para captar clientes'],
        'empresas-de-desarrollo-web' => ['empresas de diseño y desarrollo web', 'webs corporativas, tiendas online y aplicaciones web'],
        'startups' => ['startups', 'empresas emergentes de base tecnológica con producto propio'],
        'agencias-seo' => ['agencias SEO', 'posicionamiento en Google, SEO local, técnico y de contenidos'],
        'desarrollo-de-software' => ['empresas de software', 'software a medida, ERP, aplicaciones y programación para empresas'],
        'gestion-de-redes-sociales' => ['agencias de redes sociales', 'contenido, community management y campañas en redes sociales'],
        'diseno-grafico-y-branding' => ['estudios de diseño gráfico', 'identidad de marca, logotipos, packaging y piezas gráficas'],
        'fotografia-y-video' => ['productoras audiovisuales', 'fotografía, vídeo corporativo, dron y contenido audiovisual'],
        'marketing-agroalimentario' => ['agencias de agromarketing', 'marketing y comunicación para el sector hortofrutícola y agroalimentario'],
        'tiendas-online' => ['agencias de ecommerce', 'tiendas online, marketplaces y venta por internet'],
        'consultoria-it' => ['consultoras informáticas', 'sistemas, redes, soporte técnico y transformación digital'],
        'ciberseguridad' => ['empresas de ciberseguridad', 'auditorías, protección de datos, copias de seguridad y seguridad de sistemas'],
        'formacion-digital' => ['centros de formación digital', 'cursos de tecnología, programación y marketing digital'],
        'coworkings' => ['espacios de coworking', 'puestos de trabajo, despachos y salas para profesionales y empresas'],
        'agencias-google-ads' => ['agencias de Google Ads', 'campañas de Google Ads, Shopping y YouTube'],
        'agencias-meta-ads' => ['agencias de Meta Ads', 'campañas de Meta Ads en Facebook e Instagram'],
        'agentes-digitalizadores' => ['empresas del Kit Digital', 'soluciones de digitalización subvencionadas para pymes y autónomos'],
        'aplicaciones-moviles' => ['desarrolladores de apps', 'aplicaciones móviles para iOS y Android'],
        'agencias-de-publicidad' => ['agencias de publicidad', 'campañas, creatividad, planificación de medios y cartelería'],
        'mantenimiento-web' => ['proveedores de mantenimiento web', 'actualizaciones, copias, seguridad y soporte de páginas web'],
        'consultoria-ia' => ['empresas de inteligencia artificial', 'inteligencia artificial, automatización de procesos y chatbots'],
    ],

    // Páginas indexables por municipio. Almería capital se excluye: reúne casi todo el directorio y competiría con /empresas y la portada.
    'municipality_pages' => ['min_companies' => 10, 'exclude' => ['almeria']],

    'families' => [
        ['agencias-de-marketing', 'agencias-seo', 'agencias-google-ads', 'agencias-meta-ads', 'gestion-de-redes-sociales', 'agencias-de-publicidad', 'diseno-grafico-y-branding', 'marketing-agroalimentario', 'fotografia-y-video', 'empresas-de-desarrollo-web'],
        ['empresas-de-desarrollo-web', 'desarrollo-de-software', 'aplicaciones-moviles', 'tiendas-online', 'mantenimiento-web', 'consultoria-it', 'ciberseguridad', 'consultoria-ia', 'agentes-digitalizadores', 'agencias-seo'],
        ['startups', 'coworkings', 'formacion-digital', 'consultoria-ia', 'desarrollo-de-software'],
    ],
];
