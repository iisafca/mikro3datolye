/* Sohbet uygulaması için service worker: bildirimler.
   Sunucu içeriksiz bir "yeni mesaj var" sinyali gönderir; burası okunmamış mesajları sohbet?api=bildirim'den çekip gösterir.
   Sayfaları önbelleğe almaz. */
var IKON = '/sohbet-icon.php?s=192', ROZET = '/sohbet-icon.php?r=1';

self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) { e.waitUntil(self.clients.claim()); });

function rozet(n) {
  if (!self.navigator || !('setAppBadge' in self.navigator)) return Promise.resolve();
  return (n ? self.navigator.setAppBadge(n) : self.navigator.clearAppBadge()).catch(function () {});
}

self.addEventListener('push', function (e) {
  e.waitUntil(Promise.all([
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }),
    fetch('/sohbet?api=bildirim', { credentials: 'include', cache: 'no-store' }).then(function (r) { return r.json(); }).catch(function () { return null; })
  ]).then(function (x) {
    var pencereler = x[0], d = x[1];
    if (d && d.cikis) {                       // oturum kapanmış: bu cihaza artık bildirim gelmesin
      return self.registration.pushManager.getSubscription().then(function (s) { if (s) return s.unsubscribe(); });
    }
    var bakiyor = pencereler.some(function (c) { return c.visibilityState === 'visible' && c.focused; });
    var dene = d && d.dene ? self.registration.showNotification('Bildirimler çalışıyor ✓', {
      body: 'Yeni mesaj gelince bu cihazda böyle bildirim göreceksiniz.', tag: 'dene', icon: IKON, badge: ROZET, data: { k: '' }
    }) : Promise.resolve();
    return Promise.all([dene, rozet(d ? d.toplam : 0)]).then(function () {
      if (bakiyor) return;
      if (d && d.dene && !d.k.length) return;
      if (!d) return self.registration.showNotification('Sohbet', { body: 'Yeni mesaj var.', tag: 'so', icon: IKON, badge: ROZET, data: { k: '' } });
      return self.registration.getNotifications().then(function (acik) {
        var var_ = {}; d.k.forEach(function (k) { var_[k.k] = 1; });
        acik.forEach(function (n) { if (!var_[n.tag] && n.tag !== 'dene') n.close(); });    // başka cihazda okunanlar kalkar
        return Promise.all(d.k.slice(0, 4).map(function (k, i) {
          var baslik = k.bahs ? k.bahs + ' sizden bahsetti · Genel' : k.k === 'g' ? k.kim + ' · Genel' : k.kim;
          var govde = (k.n > 1 ? k.n + ' yeni mesaj · ' : '') + k.t;
          return self.registration.showNotification(baslik, {
            body: govde, tag: k.k, renotify: i === 0, icon: IKON, badge: ROZET,
            timestamp: k.z * 1000, data: { k: k.k }, vibrate: [120, 60, 120]
          });
        }));
      });
    });
  }));
});

self.addEventListener('notificationclick', function (e) {
  e.notification.close();
  var k = (e.notification.data && e.notification.data.k) || '';
  e.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (L) {
    for (var i = 0; i < L.length; i++) {
      if (/\/sohbet(\?|#|$)/.test(L[i].url) && 'focus' in L[i]) {
        if (k) L[i].postMessage({ ac: k });
        return L[i].focus();
      }
    }
    return self.clients.openWindow('/sohbet' + (k ? '?k=' + encodeURIComponent(k) : ''));
  }));
});
