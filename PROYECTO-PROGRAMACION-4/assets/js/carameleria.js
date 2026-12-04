/* ==========================================
   CinePleX - GESTIÓN Y FILTRADO DE CARAMELERÍA
   Categorías y Subcategorías Dinámicas
   ========================================== */

let CARAMELERIA_DATA = {
  palomitas: {
    nombre: 'Cotufas & Palomitas',
    descripcion: 'Recién hechas, crujientes y con el inconfundible aroma del cine.',
    subcategorias: [
      { id: 'saladas', nombre: 'Saladas' },
      { id: 'dulces', nombre: 'Dulces' }
    ],
    productos: [
      // SALADAS: 3 tamaños (Grandes, Medianas, Pequeñas)
      {
        id: 'palomita-salada-grande',
        nombre: 'Cotufas Saladas Grandes',
        categoria: 'palomitas',
        subcategoria: 'saladas',
        tamano: 'Grande • 170 oz',
        tipo: 'Snack',
        precio: 7.50,
        descripcion: 'Balde gigante familiar recién preparado con mantequilla artesanal y sal dorada.',
        badge: 'Familiar',
        badgeColor: 'bg-purple-900/60 border-purple-500 text-purple-200',
        img: 'https://images.unsplash.com/photo-1578849278619-e73505e9610f?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'palomita-salada-mediana',
        nombre: 'Cotufas Saladas Medianas',
        categoria: 'palomitas',
        subcategoria: 'saladas',
        tamano: 'Mediana • 100 oz',
        tipo: 'Snack',
        precio: 5.50,
        descripcion: 'La porción perfecta para acompañar tu película con el clásico toque de mantequilla.',
        badge: 'Clásica',
        badgeColor: 'bg-blue-900/60 border-blue-500 text-blue-200',
        img: 'https://images.unsplash.com/photo-1505686994434-e3cc5abf1330?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'palomita-salada-pequena',
        nombre: 'Cotufas Saladas Pequeñas',
        categoria: 'palomitas',
        subcategoria: 'saladas',
        tamano: 'Pequeña • 50 oz',
        tipo: 'Snack',
        precio: 3.50,
        descripcion: 'Bolsa individual crocante y ligera, ideal para un antojo rápido en sala.',
        badge: 'Individual',
        badgeColor: 'bg-zinc-800 border-zinc-600 text-zinc-300',
        img: 'https://images.unsplash.com/photo-1585647347483-22b66260dfff?auto=format&fit=crop&w=600&q=80'
      },
      // DULCES: 3 tamaños (Grandes, Medianas, Pequeñas)
      {
        id: 'palomita-dulce-grande',
        nombre: 'Cotufas Caramelizadas Grandes',
        categoria: 'palomitas',
        subcategoria: 'dulces',
        tamano: 'Grande • 170 oz',
        tipo: 'Snack',
        precio: 8.50,
        descripcion: 'Balde familiar con baño generoso de caramelo crujiente importado estilo gourmet.',
        badge: 'Gourmet',
        badgeColor: 'bg-amber-900/60 border-amber-500 text-amber-200',
        img: 'https://images.unsplash.com/photo-1585647347382-223bdb0dca9df?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'palomita-dulce-mediana',
        nombre: 'Cotufas Caramelizadas Medianas',
        categoria: 'palomitas',
        subcategoria: 'dulces',
        tamano: 'Mediana • 100 oz',
        tipo: 'Snack',
        precio: 6.50,
        descripcion: 'El equilibrio irresistible entre el maíz crocante y dulce caramelo tostado.',
        badge: 'Popular',
        badgeColor: 'bg-purple-900/60 border-purple-500 text-purple-200',
        img: 'https://images.unsplash.com/photo-1512149177596-f817c7ef5d4c?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'palomita-dulce-pequena',
        nombre: 'Cotufas Caramelizadas Pequeñas',
        categoria: 'palomitas',
        subcategoria: 'dulces',
        tamano: 'Pequeña • 50 oz',
        tipo: 'Snack',
        precio: 4.50,
        descripcion: 'Porción personal dulce, dorada y crocante para disfrutar de principio a fin.',
        badge: 'Individual',
        badgeColor: 'bg-zinc-800 border-zinc-600 text-zinc-300',
        img: 'https://images.unsplash.com/photo-1578849278619-e73505e9610f?auto=format&fit=crop&w=600&q=80'
      }
    ]
  },

  bebidas: {
    nombre: 'Bebidas',
    descripcion: 'Refrescantes, frías y listas para acompañar tus combos en sala.',
    subcategorias: [
      { id: 'refrescos', nombre: 'Refrescos' },
      { id: 'agua', nombre: 'Agua' },
      { id: 'nestea', nombre: 'Nestea' },
      { id: 'frapes', nombre: 'Frappés' },
      { id: 'jugos', nombre: 'Jugos' },
      { id: 'bebidas-alcoholicas', nombre: 'Bebidas Alcohólicas' }
    ],
    productos: [
      // Refrescos
      {
        id: 'bebida-coca-cola',
        nombre: 'Coca-Cola Sabor Original (500ml)',
        categoria: 'bebidas',
        subcategoria: 'refrescos',
        tamano: '500 ml • Fría',
        tipo: 'Bebida',
        precio: 2.50,
        descripcion: 'El sabor clásico refrescante que no puede faltar con tus cotufas.',
        badge: 'Favorito',
        badgeColor: 'bg-red-900/60 border-red-500 text-red-200',
        img: 'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'bebida-coca-cola-zero',
        nombre: 'Coca-Cola Sin Azúcar (500ml)',
        categoria: 'bebidas',
        subcategoria: 'refrescos',
        tamano: '500 ml • Zero Azúcar',
        tipo: 'Bebida',
        precio: 2.50,
        descripcion: 'Todo el sabor refrescante de Coca-Cola con cero calorías.',
        badge: 'Zero',
        badgeColor: 'bg-zinc-900 border-zinc-600 text-zinc-300',
        img: 'https://images.unsplash.com/photo-1554866585-cd94860890b7?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'bebida-chinotto',
        nombre: 'Chinotto Limón-Lima (500ml)',
        categoria: 'bebidas',
        subcategoria: 'refrescos',
        tamano: '500 ml • Cítrico',
        tipo: 'Bebida',
        precio: 2.25,
        descripcion: 'Refresco transparente con chispeante y refrescante sabor a limón.',
        badge: 'Refrescante',
        badgeColor: 'bg-emerald-900/60 border-emerald-500 text-emerald-200',
        img: 'https://images.unsplash.com/photo-1625772299848-391b6a87d7b3?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'bebida-frescolita',
        nombre: 'Frescolita Tradicional (500ml)',
        categoria: 'bebidas',
        subcategoria: 'refrescos',
        tamano: '500 ml • Roja',
        tipo: 'Bebida',
        precio: 2.25,
        descripcion: 'El inconfundible sabor dulce tradicional de nuestra tierra.',
        badge: 'Tradicional',
        badgeColor: 'bg-red-900/60 border-red-500 text-red-200',
        img: 'https://images.unsplash.com/photo-1581009146145-b5ef050c2e1e?auto=format&fit=crop&w=600&q=80'
      },
      // Agua
      {
        id: 'bebida-agua-mineral',
        nombre: 'Agua Mineral Minalba (600ml)',
        categoria: 'bebidas',
        subcategoria: 'agua',
        tamano: '600 ml • Sin Gas',
        tipo: 'Bebida',
        precio: 1.50,
        descripcion: 'Pura, cristalina y refrescante para hidratarte al máximo.',
        badge: 'Natural',
        badgeColor: 'bg-cyan-900/60 border-cyan-500 text-cyan-200',
        img: 'https://images.unsplash.com/photo-1548839140-29a749e1bc4e?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'bebida-agua-gas',
        nombre: 'Agua Mineral con Gas (355ml)',
        categoria: 'bebidas',
        subcategoria: 'agua',
        tamano: '355 ml • Con Gas',
        tipo: 'Bebida',
        precio: 1.75,
        descripcion: 'Agua mineral gasificada servida con rodaja de limón.',
        badge: 'Con Gas',
        badgeColor: 'bg-cyan-900/60 border-cyan-500 text-cyan-200',
        img: 'https://images.unsplash.com/photo-1559839914-17aae19cec71?auto=format&fit=crop&w=600&q=80'
      },
      // Nestea
      {
        id: 'bebida-nestea-limon',
        nombre: 'Nestea Helado de Limón (500ml)',
        categoria: 'bebidas',
        subcategoria: 'nestea',
        tamano: 'Vaso 500 ml • Helado',
        tipo: 'Bebida',
        precio: 2.50,
        descripcion: 'Té negro frío con el inconfundible toque cítrico de limón y hielo.',
        badge: 'Helado',
        badgeColor: 'bg-yellow-900/60 border-yellow-500 text-yellow-200',
        img: 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'bebida-nestea-durazno',
        nombre: 'Nestea Helado de Durazno (500ml)',
        categoria: 'bebidas',
        subcategoria: 'nestea',
        tamano: 'Vaso 500 ml • Helado',
        tipo: 'Bebida',
        precio: 2.50,
        descripcion: 'Refrescante té helado con intenso y suave aroma a durazno maduro.',
        badge: 'Durazno',
        badgeColor: 'bg-amber-900/60 border-amber-500 text-amber-200',
        img: 'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?auto=format&fit=crop&w=600&q=80'
      },
      // Frappés
      {
        id: 'bebida-frappe-moca',
        nombre: 'Frappé Moca Caramel VIP',
        categoria: 'bebidas',
        subcategoria: 'frapes',
        tamano: 'Vaso 450 ml • Gourmet',
        tipo: 'Bebida',
        precio: 4.50,
        descripcion: 'Café moca granizado con crema batida chantilly y espiral de caramelo.',
        badge: 'VIP Bar',
        badgeColor: 'bg-purple-900/60 border-purple-500 text-purple-200',
        img: 'https://images.unsplash.com/photo-1572490122747-3968b75cc699?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'bebida-frappe-oreo',
        nombre: 'Frappé Oreo Delight Cream',
        categoria: 'bebidas',
        subcategoria: 'frapes',
        tamano: 'Vaso 450 ml • Dulce',
        tipo: 'Bebida',
        precio: 4.50,
        descripcion: 'Cremoso batido helado con trozos crujientes de galletas Oreo.',
        badge: 'Popular',
        badgeColor: 'bg-zinc-800 border-purple-500 text-purple-300',
        img: 'https://images.unsplash.com/photo-1517256064527-09c73fc73e38?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'bebida-frappe-fresa',
        nombre: 'Frappé Fresa Silvestre',
        categoria: 'bebidas',
        subcategoria: 'frapes',
        tamano: 'Vaso 450 ml • Frutal',
        tipo: 'Bebida',
        precio: 4.25,
        descripcion: 'Frappé natural a base de fresas frescas con toque dulce de frambuesa.',
        badge: 'Frutal',
        badgeColor: 'bg-pink-900/60 border-pink-500 text-pink-200',
        img: 'https://images.unsplash.com/photo-1502741224143-90386d7f8c82?auto=format&fit=crop&w=600&q=80'
      },
      // Jugos
      {
        id: 'bebida-jugo-naranja',
        nombre: 'Jugo Natural de Naranja (350ml)',
        categoria: 'bebidas',
        subcategoria: 'jugos',
        tamano: '350 ml • 100% Natural',
        tipo: 'Bebida',
        precio: 3.00,
        descripcion: 'Naranjas recién exprimidas, sin conservantes y cargado de vitamina C.',
        badge: '100% Natural',
        badgeColor: 'bg-orange-900/60 border-orange-500 text-orange-200',
        img: 'https://images.unsplash.com/photo-1613478223719-2ab802602423?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'bebida-jugo-manzana',
        nombre: 'Jugo de Manzana Selección (350ml)',
        categoria: 'bebidas',
        subcategoria: 'jugos',
        tamano: '350 ml • Delicioso',
        tipo: 'Bebida',
        precio: 2.75,
        descripcion: 'Suave néctar de manzana dulce y refrescante listo para beber.',
        badge: 'Fruta',
        badgeColor: 'bg-amber-900/60 border-amber-500 text-amber-200',
        img: 'https://images.unsplash.com/photo-1600271886742-f049cd451bba?auto=format&fit=crop&w=600&q=80'
      },
      // Bebidas Alcohólicas (+18)
      {
        id: 'bebida-cerveza-polar',
        nombre: 'Cerveza Polar Pilsen (330ml)',
        categoria: 'bebidas',
        subcategoria: 'bebidas-alcoholicas',
        tamano: 'Lata 330 ml • +18',
        tipo: 'Bebida',
        precio: 3.00,
        descripcion: 'Cerveza rubia tipo pilsen servida en su punto óptimo de frío polar.',
        badge: '+18 Adultos',
        badgeColor: 'bg-blue-900/60 border-blue-500 text-blue-200',
        img: 'https://images.unsplash.com/photo-1608270118029-79a613f1ff28?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'bebida-cerveza-corona',
        nombre: 'Cerveza Corona Extra (355ml)',
        categoria: 'bebidas',
        subcategoria: 'bebidas-alcoholicas',
        tamano: 'Botella 355 ml • +18',
        tipo: 'Bebida',
        precio: 4.00,
        descripcion: 'Cerveza clara mexicana premium acompañada de su rodaja de limón fresco.',
        badge: '+18 Premium',
        badgeColor: 'bg-yellow-900/60 border-yellow-500 text-yellow-200',
        img: 'https://images.unsplash.com/photo-1584225064785-c62a8b43d148?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'bebida-smirnoff-ice',
        nombre: 'Smirnoff Ice Original (300ml)',
        categoria: 'bebidas',
        subcategoria: 'bebidas-alcoholicas',
        tamano: 'Botella 300 ml • +18',
        tipo: 'Bebida',
        precio: 4.50,
        descripcion: 'Bebida alcohólica sabor a limón chispeante, refrescante y ligera.',
        badge: '+18 Cóctel',
        badgeColor: 'bg-red-900/60 border-red-500 text-red-200',
        img: 'https://images.unsplash.com/photo-1551024709-8f23befc6f87?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'bebida-vino-tinto',
        nombre: 'Copa de Vino Tinto Reserva',
        categoria: 'bebidas',
        subcategoria: 'bebidas-alcoholicas',
        tamano: 'Copa 180 ml • VIP',
        tipo: 'Bebida',
        precio: 5.50,
        descripcion: 'Cabernet Sauvignon con notas de roble, ideal para las salas VIP de estreno.',
        badge: '+18 Sala VIP',
        badgeColor: 'bg-purple-900/70 border-purple-500 text-purple-200',
        img: 'https://images.unsplash.com/photo-1510812431401-41d2bd2722f3?auto=format&fit=crop&w=600&q=80'
      }
    ]
  },

  dulces: {
    nombre: 'Dulces & Confitería',
    descripcion: 'Tus golosinas, chocolates y galletas favoritas para la función.',
    subcategorias: [
      { id: 'chocolates', nombre: 'Chocolates' },
      { id: 'gomitas', nombre: 'Gomitas' },
      { id: 'chupetas', nombre: 'Chupetas' },
      { id: 'flips', nombre: 'Flips' },
      { id: 'galletas', nombre: 'Galletas' }
    ],
    productos: [
      // Chocolates
      {
        id: 'dulce-pirulin',
        nombre: 'Pirulin Lata Tradicional (300g)',
        categoria: 'dulces',
        subcategoria: 'chocolates',
        tamano: 'Lata 300g • Clásico',
        tipo: 'Dulce',
        precio: 5.00,
        descripcion: 'Crujientes barquillos de trigo rellenos de crema de chocolate y avellana.',
        badge: 'Icónico',
        badgeColor: 'bg-amber-900/60 border-amber-500 text-amber-200',
        img: 'https://images.unsplash.com/photo-1549007994-cb92caebd54b?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'dulce-toronto',
        nombre: 'Bombones Toronto Savoy (Pack x6)',
        categoria: 'dulces',
        subcategoria: 'chocolates',
        tamano: 'Pack 6 uds • Avellana',
        tipo: 'Dulce',
        precio: 3.50,
        descripcion: 'Avellana entera tostada cubierta de chocolate con leche Savoy y toque de cacao.',
        badge: 'Favorito',
        badgeColor: 'bg-purple-900/60 border-purple-500 text-purple-200',
        img: 'https://images.unsplash.com/photo-1511381939415-e44015466834?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'dulce-savoy-leche',
        nombre: 'Barra Savoy Chocolate con Leche (130g)',
        categoria: 'dulces',
        subcategoria: 'chocolates',
        tamano: 'Barra 130g • Con Leche',
        tipo: 'Dulce',
        precio: 2.80,
        descripcion: 'El gran chocolate criollo por excelencia, cremoso y delicioso.',
        badge: 'Tradicional',
        badgeColor: 'bg-amber-900/60 border-amber-500 text-amber-200',
        img: 'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'dulce-myms-peanut',
        nombre: 'M&M\'s Peanut Maní (90g)',
        categoria: 'dulces',
        subcategoria: 'chocolates',
        tamano: 'Bolsa 90g • Cacahuate',
        tipo: 'Dulce',
        precio: 3.00,
        descripcion: 'Pastillas de chocolate con leche confitadas con centro de maní tostado.',
        badge: 'Importado',
        badgeColor: 'bg-yellow-900/60 border-yellow-500 text-yellow-200',
        img: 'https://images.unsplash.com/photo-1581798459219-318e76aecc7b?auto=format&fit=crop&w=600&q=80'
      },
      // Gomitas
      {
        id: 'dulce-trolli-worms',
        nombre: 'Trolli Gusanos Ácidos Glow Worms (100g)',
        categoria: 'dulces',
        subcategoria: 'gomitas',
        tamano: 'Bolsa 100g • Ácido',
        tipo: 'Dulce',
        precio: 2.50,
        descripcion: 'Gomitas frutales con divertida forma de gusano y recubrimiento ácido.',
        badge: 'Ácido',
        badgeColor: 'bg-lime-900/60 border-lime-500 text-lime-200',
        img: 'https://images.unsplash.com/photo-1582058091505-f87a2e55a40f?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'dulce-haribo-ositos',
        nombre: 'Haribo Ositos de Oro (100g)',
        categoria: 'dulces',
        subcategoria: 'gomitas',
        tamano: 'Bolsa 100g • Clásico',
        tipo: 'Dulce',
        precio: 2.80,
        descripcion: 'Los ositos de gomita más famosos del mundo con jugosos sabores frutales.',
        badge: 'Clásico',
        badgeColor: 'bg-yellow-900/60 border-yellow-500 text-yellow-200',
        img: 'https://images.unsplash.com/photo-1579294800821-694d95e86143?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'dulce-moritas',
        nombre: 'Gomitas Moritas Silvestres (90g)',
        categoria: 'dulces',
        subcategoria: 'gomitas',
        tamano: 'Bolsa 90g • Moras',
        tipo: 'Dulce',
        precio: 2.00,
        descripcion: 'Gomitas con textura granulada azucarada sabor a mora negra y roja.',
        badge: 'Dulce',
        badgeColor: 'bg-purple-900/60 border-purple-500 text-purple-200',
        img: 'https://images.unsplash.com/photo-1582058091505-f87a2e55a40f?auto=format&fit=crop&w=600&q=80'
      },
      // Chupetas
      {
        id: 'dulce-bonbonbum',
        nombre: 'Chupetas Bon Bon Bum Fresa (Pack x3)',
        categoria: 'dulces',
        subcategoria: 'chupetas',
        tamano: 'Pack x3 • Con Chicle',
        tipo: 'Dulce',
        precio: 1.50,
        descripcion: 'Caramelo duro sabor fresa intensa relleno con chicle masticable.',
        badge: 'Popular',
        badgeColor: 'bg-pink-900/60 border-pink-500 text-pink-200',
        img: 'https://images.unsplash.com/photo-1575224300306-1b8da36134ec?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'dulce-pop-choc',
        nombre: 'Chupeta Pop Choc con Chocolate (Pack x2)',
        categoria: 'dulces',
        subcategoria: 'chupetas',
        tamano: 'Pack x2 • Chocolate',
        tipo: 'Dulce',
        precio: 1.25,
        descripcion: 'Chupeta con cobertura crujiente de rico chocolate con leche.',
        badge: 'Choco',
        badgeColor: 'bg-amber-900/60 border-amber-500 text-amber-200',
        img: 'https://images.unsplash.com/photo-1575224300306-1b8da36134ec?auto=format&fit=crop&w=600&q=80'
      },
      // Flips
      {
        id: 'dulce-flips-chocolate',
        nombre: 'Flips Chocolate Familiar (220g)',
        categoria: 'dulces',
        subcategoria: 'flips',
        tamano: 'Caja 220g • Chocolate',
        tipo: 'Dulce',
        precio: 4.00,
        descripcion: 'Almohadillas de cereal crujiente generosamente rellenas de chocolate.',
        badge: 'Favorito',
        badgeColor: 'bg-amber-900/60 border-amber-500 text-amber-200',
        img: 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'dulce-flips-dulcedeleche',
        nombre: 'Flips Dulce de Leche (220g)',
        categoria: 'dulces',
        subcategoria: 'flips',
        tamano: 'Caja 220g • Arequipe',
        tipo: 'Dulce',
        precio: 4.00,
        descripcion: 'Cereal almohadilla inflado relleno de suave y delicioso dulce de leche.',
        badge: 'Irresistible',
        badgeColor: 'bg-yellow-900/60 border-yellow-500 text-yellow-200',
        img: 'https://images.unsplash.com/photo-1584308666744-24d5c474f2ae?auto=format&fit=crop&w=600&q=80'
      },
      // Galletas
      {
        id: 'dulce-oreo',
        nombre: 'Galletas Oreo Clásicas (117g)',
        categoria: 'dulces',
        subcategoria: 'galletas',
        tamano: 'Tubo 117g • Vainilla',
        tipo: 'Dulce',
        precio: 2.20,
        descripcion: 'Galletas de cacao oscuro con delicioso relleno de crema de vainilla.',
        badge: 'Top Cine',
        badgeColor: 'bg-zinc-800 border-zinc-500 text-zinc-200',
        img: 'https://images.unsplash.com/photo-1558961363-fa8fdf82db35?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'dulce-susy',
        nombre: 'Galletas Susy Savoy (Paquete)',
        categoria: 'dulces',
        subcategoria: 'galletas',
        tamano: 'Paquete 50g • Wafer',
        tipo: 'Dulce',
        precio: 1.80,
        descripcion: 'Oblea crocante con múltiples capas de crema de chocolate Savoy.',
        badge: 'Nacional',
        badgeColor: 'bg-red-900/60 border-red-500 text-red-200',
        img: 'https://images.unsplash.com/photo-1499636136210-6f4ee915583e?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'dulce-chips-ahoy',
        nombre: 'Galletas Chips Ahoy con Chispas (128g)',
        categoria: 'dulces',
        subcategoria: 'galletas',
        tamano: 'Bolsa 128g • Chispas',
        tipo: 'Dulce',
        precio: 2.50,
        descripcion: 'Galletas horneadas crujientes cargadas de chispas de chocolate real.',
        badge: 'Crocante',
        badgeColor: 'bg-blue-900/60 border-blue-500 text-blue-200',
        img: 'https://images.unsplash.com/photo-1499636136210-6f4ee915583e?auto=format&fit=crop&w=600&q=80'
      }
    ]
  },

  snacks: {
    nombre: 'Snacks & Aperitivos',
    descripcion: 'Papas, nachos calientes, platanitos y bocadillos salados crujientes.',
    subcategorias: [
      { id: 'papas', nombre: 'Papas' },
      { id: 'nachos', nombre: 'Nachos' },
      { id: 'platanitos', nombre: 'Platanitos' },
      { id: 'iselitas', nombre: 'Iselitas' },
      { id: 'otro', nombre: 'Otro' }
    ],
    productos: [
      // Papas
      {
        id: 'snack-pringles-original',
        nombre: 'Papas Pringles Original (124g)',
        categoria: 'snacks',
        subcategoria: 'papas',
        tamano: 'Tubo 124g • Sal',
        tipo: 'Snack',
        precio: 4.50,
        descripcion: 'Papas crujientes en su reconocido tubo protector con sal al punto.',
        badge: 'Importado',
        badgeColor: 'bg-red-900/60 border-red-500 text-red-200',
        img: 'https://images.unsplash.com/photo-1566478989037-eec170784d0b?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'snack-pringles-cheddar',
        nombre: 'Papas Pringles Cheddar Cheese (124g)',
        categoria: 'snacks',
        subcategoria: 'papas',
        tamano: 'Tubo 124g • Queso',
        tipo: 'Snack',
        precio: 4.50,
        descripcion: 'Sabor intenso a queso cheddar en cada una de sus hojuelas crocantes.',
        badge: 'Queso',
        badgeColor: 'bg-amber-900/60 border-amber-500 text-amber-200',
        img: 'https://images.unsplash.com/photo-1527661591475-527312dd65f5?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'snack-ruffles',
        nombre: 'Papas Ruffles Mega Queso (115g)',
        categoria: 'snacks',
        subcategoria: 'papas',
        tamano: 'Bolsa 115g • Onduladas',
        tipo: 'Snack',
        precio: 3.20,
        descripcion: 'Papas con ondas crujientes sazonadas con doble cubierta de queso cheddar.',
        badge: 'Popular',
        badgeColor: 'bg-blue-900/60 border-blue-500 text-blue-200',
        img: 'https://images.unsplash.com/photo-1566478989037-eec170784d0b?auto=format&fit=crop&w=600&q=80'
      },
      // Nachos
      {
        id: 'snack-nachos-cheddar',
        nombre: 'Nachos Clásicos con Queso Cheddar',
        categoria: 'snacks',
        subcategoria: 'nachos',
        tamano: 'Bandeja • Caliente',
        tipo: 'Snack',
        precio: 6.99,
        descripcion: 'Totopos triangulares de maíz crujiente bañados con abundante queso cheddar caliente.',
        badge: 'Estrella',
        badgeColor: 'bg-yellow-900/60 border-yellow-500 text-yellow-200',
        img: 'https://images.unsplash.com/photo-1513456852971-30c0b8199d4d?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'snack-nachos-mega',
        nombre: 'Nachos Mega Fiesta con Jalapeños',
        categoria: 'snacks',
        subcategoria: 'nachos',
        tamano: 'Bandeja Doble • Picante',
        tipo: 'Snack',
        precio: 8.50,
        descripcion: 'Doble ración de totopos con doble queso fundido y rodajas de jalapeños encurtidos.',
        badge: 'Picante',
        badgeColor: 'bg-red-900/60 border-red-500 text-red-200',
        img: 'https://images.unsplash.com/photo-1513456852971-30c0b8199d4d?auto=format&fit=crop&w=600&q=80'
      },
      // Platanitos
      {
        id: 'snack-platanitos-sal',
        nombre: 'Platanitos Tostones con Sal Marina (100g)',
        categoria: 'snacks',
        subcategoria: 'platanitos',
        tamano: 'Bolsa 100g • Sal Marina',
        tipo: 'Snack',
        precio: 2.20,
        descripcion: 'Finas láminas de plátano verde fritas a la perfección con sal marina crujiente.',
        badge: 'Natural',
        badgeColor: 'bg-emerald-900/60 border-emerald-500 text-emerald-200',
        img: 'https://images.unsplash.com/photo-1621996346565-e3d5d62810f5?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'snack-platanitos-ajo',
        nombre: 'Platanitos Sazonados con Ajo (100g)',
        categoria: 'snacks',
        subcategoria: 'platanitos',
        tamano: 'Bolsa 100g • Ajo Gourmet',
        tipo: 'Snack',
        precio: 2.50,
        descripcion: 'Tostones artesanales con toque especial de ajo tostado y hierbas aromáticas.',
        badge: 'Sabor Intenso',
        badgeColor: 'bg-lime-900/60 border-lime-500 text-lime-200',
        img: 'https://images.unsplash.com/photo-1621996346565-e3d5d62810f5?auto=format&fit=crop&w=600&q=80'
      },
      // Iselitas
      {
        id: 'snack-iselitas',
        nombre: 'Palitos Iselitas Salados Clásicos',
        categoria: 'snacks',
        subcategoria: 'iselitas',
        tamano: 'Bolsa 80g • Horneados',
        tipo: 'Snack',
        precio: 2.00,
        descripcion: 'Los clásicos palitos de trigo horneados y salados, ligeros y adictivos.',
        badge: 'Clásico',
        badgeColor: 'bg-amber-900/60 border-amber-500 text-amber-200',
        img: 'https://images.unsplash.com/photo-1586190848861-99aa4a171e90?auto=format&fit=crop&w=600&q=80'
      },
      // Otro
      {
        id: 'snack-tequenos',
        nombre: 'Tequeños Crujientes de Cine (Pack x5)',
        categoria: 'snacks',
        subcategoria: 'otro',
        tamano: '5 unidades • Tártara',
        tipo: 'Snack',
        precio: 6.50,
        descripcion: 'Masa fina dorada rellena de queso blanco semiduro derretido con salsa tártara.',
        badge: 'Caliente',
        badgeColor: 'bg-purple-900/60 border-purple-500 text-purple-200',
        img: 'https://images.unsplash.com/photo-1541592106381-b31e9677c0e5?auto=format&fit=crop&w=600&q=80'
      },
      {
        id: 'snack-mani-salado',
        nombre: 'Maní Salado Tostado de Cine (100g)',
        categoria: 'snacks',
        subcategoria: 'otro',
        tamano: 'Bolsa 100g • Tostado',
        tipo: 'Snack',
        precio: 1.80,
        descripcion: 'Cacahuates seleccionados, tostados lentamente al horno con punto exacto de sal.',
        badge: 'Crocante',
        badgeColor: 'bg-zinc-800 border-zinc-600 text-zinc-300',
        img: 'https://images.unsplash.com/photo-1534422298391-e4f8c172dddb?auto=format&fit=crop&w=600&q=80'
      }
    ]
  }
};

// Estado actual de navegación en Caramelería
let currentCategory = 'combos';
let currentSubcategory = 'todas';

// Inicialización cuando carga el DOM
document.addEventListener('DOMContentLoaded', () => {
  initCarameleriaFilters();
});

function initCarameleriaFilters() {
  const filterBtns = document.querySelectorAll('.candy-filter-btn');
  filterBtns.forEach(btn => {
    btn.addEventListener('click', () => {
      const cat = btn.getAttribute('data-cat');
      selectCategory(cat);
    });
  });

  const subcatContainer = document.getElementById('candySubcategoriesBar');
  if (subcatContainer) {
    subcatContainer.addEventListener('click', (event) => {
      const button = event.target.closest('[data-subcategory]');
      if (button) selectSubcategory(button.dataset.subcategory);
    });
  }

  cargarProductosDesdeBaseDatos();
}

async function cargarProductosDesdeBaseDatos() {
  const container = document.getElementById('dynamicProductsContainer');
  try {
    const response = await fetch('catalogo.php', { credentials: 'same-origin' });
    const data = await response.json();
    if (!response.ok || !data.ok) throw new Error(data.message || 'No se pudo cargar la caramelería.');

    const categoryNames = {
      combos: 'Combos',
      palomitas: 'Cotufas & Palomitas',
      bebidas: 'Bebidas',
      dulces: 'Dulces',
      snacks: 'Snacks'
    };
    const grouped = {};
    data.snacks.forEach((product) => {
      const localCategory = CARAMELERIA_DATA[product.categoria];
      if (!grouped[product.categoria]) {
        grouped[product.categoria] = {
          nombre: categoryNames[product.categoria] || categoryNames.snacks,
          descripcion: localCategory?.descripcion || 'Productos disponibles en CinePleX.',
          subcategorias: [],
          productos: []
        };
      }
      const subcategoryId = product.subcategoria || 'otros';
      if (!grouped[product.categoria].subcategorias.some((subcategory) => subcategory.id === subcategoryId)) {
        const localSubcategory = localCategory?.subcategorias.find((subcategory) => subcategory.id === subcategoryId);
        grouped[product.categoria].subcategorias.push({
          id: subcategoryId,
          nombre: localSubcategory?.nombre || subcategoryId
        });
      }
      grouped[product.categoria].productos.push({
        id: Number(product.id),
        productCode: product.codigo,
        nombre: product.nombre,
        categoria: product.categoria,
        subcategoria: subcategoryId,
        tipo: 'Snack',
        precio: Number(product.precio),
        descripcion: product.descripcion,
        badge: 'Disponible',
        badgeColor: 'bg-purple-900/60 border-purple-500 text-purple-200',
        img: product.imagen_url
      });
    });
    CARAMELERIA_DATA = grouped;
    selectCategory(CARAMELERIA_DATA[currentCategory] ? currentCategory : Object.keys(grouped)[0]);
  } catch (error) {
    if (container) {
      container.classList.remove('hidden');
      container.textContent = error.message || 'No se pudo cargar la caramelería.';
    }
  }
}

function selectCategory(catId) {
  currentCategory = catId;
  currentSubcategory = 'todas';

  // Actualizar estilos de los botones de categoría principal
  const filterBtns = document.querySelectorAll('.candy-filter-btn');
  filterBtns.forEach(btn => {
    const isThis = btn.getAttribute('data-cat') === catId;
    if (isThis) {
      btn.className = 'candy-filter-btn candy-filter-active bg-[#6d28d9] text-white px-6 py-2.5 rounded-full font-semibold text-sm shadow-md shadow-purple-900/40 border border-purple-400 transition cursor-pointer flex-shrink-0';
    } else {
      btn.className = 'candy-filter-btn bg-[#181822] text-gray-300 hover:bg-purple-950/50 hover:text-white border border-[#242430] px-6 py-2.5 rounded-full font-medium text-sm transition cursor-pointer flex-shrink-0';
    }
  });

  const subcatContainer = document.getElementById('candySubcategoriesBar');
  const bentoGrid = document.getElementById('combosBentoGrid');
  const dynamicGridContainer = document.getElementById('dynamicProductsContainer');

  // Todas las categorías, incluidos los combos, se cargan desde la base de datos.
  if (bentoGrid) bentoGrid.classList.add('hidden');
  if (dynamicGridContainer) dynamicGridContainer.classList.remove('hidden');

  const catData = CARAMELERIA_DATA[catId];
  if (!catData) {
    if (subcatContainer) subcatContainer.classList.add('hidden');
    if (dynamicGridContainer) dynamicGridContainer.textContent = 'No hay productos disponibles en esta categoría.';
    return;
  }

  // Renderizar barra de subcategorías
  renderSubcategoriesBar(catData);

  // Renderizar los productos de la categoría
  renderProducts();
}

function renderSubcategoriesBar(catData) {
  const subcatContainer = document.getElementById('candySubcategoriesBar');
  if (!subcatContainer) return;

  subcatContainer.classList.remove('hidden');

  const subcats = catData.subcategorias || [];
  let html = `
    <div class="flex items-center space-x-2 overflow-x-auto pb-4 scrollbar-none">
      <button 
        data-subcategory="todas"
        class="candy-subcat-btn ${currentSubcategory === 'todas' ? 'candy-subcat-active bg-purple-950/70 border-purple-500 text-purple-200 shadow-sm' : 'bg-[#14141a] text-gray-400 hover:text-white hover:border-purple-600/40 border-[#242430]'} border px-4 py-1.5 rounded-xl text-xs font-semibold transition cursor-pointer flex-shrink-0 flex items-center space-x-1.5">
        <span>Todas</span>
        <span class="text-[10px] px-1.5 py-0.2 rounded-full ${currentSubcategory === 'todas' ? 'bg-purple-500 text-white' : 'bg-[#242430] text-gray-400'}">${catData.productos.length}</span>
      </button>
  `;

  subcats.forEach(sub => {
    const count = catData.productos.filter(p => p.subcategoria === sub.id).length;
    const isActive = currentSubcategory === sub.id;
    html += `
      <button 
        data-subcategory="${escapeHtml(sub.id)}"
        class="candy-subcat-btn ${isActive ? 'candy-subcat-active bg-purple-950/70 border-purple-500 text-purple-200 shadow-sm' : 'bg-[#14141a] text-gray-400 hover:text-white hover:border-purple-600/40 border-[#242430]'} border px-4 py-1.5 rounded-xl text-xs font-semibold transition cursor-pointer flex-shrink-0 flex items-center space-x-1.5">
        <span>${escapeHtml(sub.nombre)}</span>
        <span class="text-[10px] px-1.5 py-0.2 rounded-full ${isActive ? 'bg-purple-500 text-white' : 'bg-[#242430] text-gray-400'}">${count}</span>
      </button>
    `;
  });

  html += `</div>`;
  subcatContainer.innerHTML = html;
}

function selectSubcategory(subcatId) {
  currentSubcategory = subcatId;
  const catData = CARAMELERIA_DATA[currentCategory];
  if (catData) {
    renderSubcategoriesBar(catData);
    renderProducts();
  }
}

function renderProducts() {
  const dynamicGridContainer = document.getElementById('dynamicProductsContainer');
  if (!dynamicGridContainer) return;

  const catData = CARAMELERIA_DATA[currentCategory];
  if (!catData) return;

  let products = catData.productos;
  if (currentSubcategory !== 'todas') {
    products = products.filter(p => p.subcategoria === currentSubcategory);
  }

  // Encabezado descriptivo de la categoría / subcategoría
  const subcatNombre = currentSubcategory === 'todas' 
    ? '' 
    : (catData.subcategorias.find(s => s.id === currentSubcategory)?.nombre || '');

  let headerHtml = `
    <div class="flex items-center justify-between mb-6">
      <div>
        <h2 class="text-xl font-bold text-white flex items-center gap-2">
          <span>          ${escapeHtml(catData.nombre)}</span>
          ${subcatNombre ? `<span class="text-purple-400 font-normal text-base">/ ${escapeHtml(subcatNombre)}</span>` : ''}
        </h2>
        <p class="text-gray-400 text-xs mt-0.5">${escapeHtml(catData.descripcion)}</p>
      </div>
      <span class="text-xs font-semibold text-gray-400 bg-[#181822] border border-[#242430] px-3 py-1 rounded-full">
        ${products.length} ${products.length === 1 ? 'producto' : 'productos'}
      </span>
    </div>
  `;

  // Grid de Cards de Productos
  let cardsHtml = `<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 items-stretch">`;

  products.forEach(p => {
    // Escapar comillas para el onclick
    cardsHtml += `
      <div class="candy-card bg-[#14141a] border border-[#242430] rounded-2xl overflow-hidden shadow-xl hover:border-purple-600/50 hover:shadow-purple-900/20 transition-all duration-300 group flex flex-col justify-between">
        <div>
          <!-- Thumbnail con Badges -->
          <div class="relative h-48 overflow-hidden bg-zinc-900">
            <div class="absolute top-3 left-3 z-10 flex flex-wrap gap-1.5 max-w-[85%]">
              <span class="text-[10px] font-bold tracking-wider px-2.5 py-0.5 rounded-full border uppercase shadow bg-purple-900/60 border-purple-500 text-purple-200">
                Disponible
              </span>
              ${p.tamano ? `
                <span class="bg-[#181822]/90 backdrop-blur-sm border border-[#242430] text-gray-300 text-[10px] font-medium px-2 py-0.5 rounded-full">
                  ${p.tamano}
                </span>
              ` : ''}
            </div>
            <img 
              src="${escapeHtml(p.img)}" 
              alt="${escapeHtml(p.nombre)}" 
              loading="lazy"
              class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
            <div class="absolute inset-0 bg-gradient-to-t from-[#14141a] via-transparent to-transparent"></div>
          </div>

          <!-- Contenido de la Card -->
          <div class="p-5">
            <h3 class="text-base font-bold text-white mb-1.5 leading-snug group-hover:text-purple-300 transition-colors">
              ${escapeHtml(p.nombre)}
            </h3>
            <p class="text-gray-400 text-xs leading-relaxed line-clamp-2">
              ${escapeHtml(p.descripcion)}
            </p>
          </div>
        </div>

        <!-- Barra Inferior de Precio y Agregar al Carrito -->
        <div class="p-5 pt-0 flex items-center justify-between border-t border-[#242430]/60 mt-2">
          <div class="flex flex-col">
            <span class="text-[10px] text-gray-400 font-medium">Precio</span>
            <span class="text-xl font-bold text-white">$${p.precio.toFixed(2)}</span>
          </div>
          <button 
            type="button"
            data-product-id="${Number(p.id)}"
            class="bg-[#6d28d9] hover:bg-[#5b21b6] active:scale-95 text-white font-semibold text-xs px-4 py-2.5 rounded-xl shadow-lg shadow-purple-950/40 transition flex items-center space-x-1.5 cursor-pointer">
            <span class="text-sm leading-none font-bold">+</span>
            <span>AGREGAR</span>
          </button>
        </div>
      </div>
    `;
  });

  cardsHtml += `</div>`;

  dynamicGridContainer.innerHTML = headerHtml + cardsHtml;
}

function escapeHtml(value) {
  return String(value).replace(/[&<>"']/g, (character) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;'
  }[character]));
}

document.addEventListener('click', (event) => {
  const button = event.target.closest('[data-product-id]');
  if (!button || !window.CineCart) return;
  const product = CARAMELERIA_DATA[currentCategory].productos.find(
    (item) => item.id === Number(button.dataset.productId)
  );
  if (!product) return;
  CineCart.addItem({
    productId: product.id,
    productCode: product.productCode,
    nombre: product.nombre,
    precio: product.precio,
    img: product.img,
    tipo: product.tipo
  });
});

