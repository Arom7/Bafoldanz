<?php

/**
 * Contenido editable de la landing pública.
 *
 * Los valores actuales son de demostración (tomados del mockup "Neon Glow")
 * y deben ser reemplazados por datos reales de BAFOLDANZ.
 *
 * Las imágenes viven en public/images/landing/. Para cambiarlas, reemplaza el
 * archivo manteniendo el mismo nombre o actualiza la ruta aquí.
 */
return [
    'brand' => [
        'name' => 'BAFOLDANZ',
        'subtitle' => 'Ballet Folklórico',
        'logo' => 'images/landing/logo.png',
    ],

    'hero' => [
        'badge' => 'Gestión 2027 · Cupos Abiertos',
        'title' => 'El Poder del Folklore en Escena',
        'subtitle' => 'Formación dancística de alto nivel para niños y jóvenes con pasión boliviana.',
        'primary_cta' => 'Clase Demostrativa Gratis',
        'secondary_cta' => 'Explorar Elencos',
        'stats' => [
            ['value' => '+12', 'label' => 'Años'],
            ['value' => '4', 'label' => 'Elencos'],
            ['value' => '100%', 'label' => 'Seguro'],
        ],
    ],

    'dances' => [
        'eyebrow' => 'Elencos Oficiales',
        'title' => 'Danzas Principales',
        'count_label' => '3 Disciplinas',
        'items' => [
            [
                'name' => 'Infantil',
                'tag' => 'Fuerza',
                'description' => 'Saltos ágiles, disciplina postural y coordinación rítmica.',
                'schedule' => 'Mar y Jue',
                'image' => 'images/landing/caporales.jpg',
                'image_alt' => 'Bailarines jóvenes de Caporales',
                'accent' => 'violet',
            ],
            [
                'name' => 'Juvenil Intermedio',
                'tag' => 'Energía',
                'description' => 'Cardio intenso, conexión con la tierra y espíritu comunitario.',
                'schedule' => 'Lun y Mié',
                'image' => 'images/landing/tinkus.jpg',
                'image_alt' => 'Elenco juvenil boliviano bailando Tinku',
                'accent' => 'violet',
            ],
            [
                'name' => 'Juvenil Avanzado',
                'tag' => 'Zapateo',
                'description' => 'Agilidad de pies, expresión alegre y compás tradicional.',
                'schedule' => 'Sábados',
                'image' => 'images/landing/salay.jpg',
                'image_alt' => 'Jóvenes bailarines de Salay cochabambino',
                'accent' => 'violet',
            ],
        ],
    ],

    'testimonial' => [
        'quote' => 'En BAFOLDANZ mi hijo encontró disciplina, amigos sanos y el orgullo de bailar nuestras tradiciones bolivianas con excelencia.',
        'author' => 'Carla Paredes',
        'role' => 'Madre de familia',
        'initials' => 'CP',
        'source' => 'Comunidad BAFOLDANZ',
    ],

    'contact' => [
        'eyebrow' => 'Consultas',
        'title' => '¿Necesitas más información?',
        'description' => 'Escríbenos y te ayudamos con el proceso de inscripción.',
    ],

    /*
     * Sección de contacto: botón de mensaje directo.
     * Edita `whatsapp_message` para cambiar el texto que se prellena
     * cuando la persona abre WhatsApp desde la landing.
     */
    'whatsapp' => 'https://wa.me/59157687697',
    'whatsapp_cta' => 'Consultar inscripciones',
    'whatsapp_message' => 'Hola, quisiera más información sobre las inscripciones de BAFOLDANZ. ¿Podrían indicarme horarios, edades disponibles y requisitos? Gracias.',
];
