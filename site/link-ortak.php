<?php
/* Bağlantılar sayfası (/linkler) ile panelin "Linkler" sekmesinin ortak parçaları. */

/* Simgeler ve renkler: panelde seçilir, sayfada gösterilir. */
const LK_ICONS = [
  'home'  => ['Web sitesi',  '<path d="M4 11l8-7 8 7v9a1 1 0 0 1-1 1h-5v-6h-4v6H5a1 1 0 0 1-1-1z"/>'],
  'insta' => ['Instagram',   '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".8"/>'],
  'bag'   => ['Alışveriş çantası', '<path d="M5 8h14l-1 13H6z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/>'],
  'tag'   => ['Etiket',      '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.4"/>'],
  'chat'  => ['Mesaj / WhatsApp', '<path d="M20 11.5a8.5 8.5 0 0 1-12.6 7.4L3 20l1.2-4.2A8.5 8.5 0 1 1 20 11.5z"/>'],
  'phone' => ['Telefon',     '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>'],
  'mail'  => ['E-posta',     '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>'],
  'play'  => ['Video',       '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M10 9l5 3-5 3z"/>'],
  'gift'  => ['Hediye',      '<rect x="3" y="8" width="18" height="13" rx="1.5"/><path d="M3 12h18M12 8v13M12 8c-1.6-3.2-5.4-4-6.2-2s2.2 2 6.2 2zm0 0c1.6-3.2 5.4-4 6.2-2s-2.2 2-6.2 2z"/>'],
  'star'  => ['Yıldız / yorum', '<path d="M12 3l2.6 5.6 6 .7-4.5 4.1 1.2 6L12 16.4 6.7 19.4l1.2-6-4.5-4.1 6-.7z"/>'],
  'pin'   => ['Konum',       '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>'],
  'link'  => ['Bağlantı',    '<path d="M10 14a4.5 4.5 0 0 0 6.4 0l3-3a4.5 4.5 0 0 0-6.4-6.4l-1 1"/><path d="M14 10a4.5 4.5 0 0 0-6.4 0l-3 3a4.5 4.5 0 0 0 6.4 6.4l1-1"/>'],
];
const LK_COLORS = ['b-sun' => 'Sarı', 'b-berry' => 'Bordo', 'b-cyan' => 'Mavi', 'b-cream' => 'Krem'];

/* İlk kurulumda tabloya yazılan bağlantılar (ve tablo yoksa sayfada gösterilenler). */
function lk_defaults(){
  return [
    ['title'=>'Web sitemiz',      'subtitle'=>'Tüm ürünler ve özel sipariş', 'url'=>'https://mikro3datolye.com.tr/',           'icon'=>'home',  'color'=>'b-sun'],
    ['title'=>'Instagram',        'subtitle'=>'@mikro3datolye',              'url'=>'https://www.instagram.com/mikro3datolye',  'icon'=>'insta', 'color'=>'b-berry'],
    ['title'=>'Shopier mağazası', 'subtitle'=>'Güvenli online alışveriş',    'url'=>'https://www.shopier.com/mikro3datolye',    'icon'=>'bag',   'color'=>'b-cyan'],
    ['title'=>'Dolap mağazası',   'subtitle'=>'Dolap üzerinden sipariş',     'url'=>'https://link.dolap.com/1e0r7d',            'icon'=>'tag',   'color'=>'b-cream'],
    ['title'=>'WhatsApp',         'subtitle'=>'Bize hemen yazın',            'url'=>'https://wa.me/905346668102?text='.rawurlencode('Merhaba, ürününüzle gelen QR koddan ulaşıyorum.'), 'icon'=>'chat', 'color'=>'b-sun'],
  ];
}
const LK_SUB_DEF  = 'Kişiye özel 3D baskı · Bursa';
const LK_NOTE_DEF = "Bizi tercih ettiğiniz için teşekkürler.\nÜrününüzün fotoğrafını paylaşırsanız @mikro3datolye'yi etiketlemeyi unutmayın.";

function lk_icon($n){ $p = LK_ICONS[$n][1] ?? LK_ICONS['link'][1]; return '<svg class="ic" viewBox="0 0 24 24" aria-hidden="true">'.$p.'</svg>'; }

/* Yalnızca güvenli adresler: https/http, mailto:, tel:. Değilse boş döner. */
function lk_url($u){
  $u = trim((string)$u);
  if ($u === '') return '';
  if (preg_match('#^(https?://)[^\s<>"]+$#i', $u)) return $u;
  if (preg_match('#^(mailto:|tel:)[^\s<>"]+$#i', $u)) return $u;
  if (preg_match('#^www\.[^\s<>"]+$#i', $u)) return 'https://'.$u;
  return '';
}
