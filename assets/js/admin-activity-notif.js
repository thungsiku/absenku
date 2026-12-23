(function () {
  'use strict';

  var bell = document.getElementById('btn-lonceng');
  var toast = document.getElementById('admin-activity-toast');
  var isStaff = document.body.classList.contains('peran-staff');
  if ((!bell && !isStaff) || (!toast && !isStaff)) return;

  var title = document.getElementById('admin-activity-toast-title');
  var text = document.getElementById('admin-activity-toast-text');
  var close = document.getElementById('admin-activity-toast-close');
  var latestId = parseInt((bell && bell.getAttribute('data-latest-id'))
    || document.body.getAttribute('data-activity-latest'), 10) || 0;
  var unread = bell ? (parseInt(bell.getAttribute('data-unread'), 10) || 0) : 0;
  var timer = 0;
  var checking = false;

  function setBadge() {
    if (!bell) return;
    var badge = document.getElementById('badge-lonceng');
    bell.setAttribute('data-unread', String(unread));
    if (unread <= 0) {
      if (badge) badge.remove();
      return;
    }
    if (!badge) {
      badge = document.createElement('span');
      badge.className = 'badge-lonceng';
      badge.id = 'badge-lonceng';
      bell.appendChild(badge);
    }
    badge.textContent = unread > 99 ? '99+' : String(unread);
  }

  function show(items) {
    if (!toast || !title || !text) return;
    var last = items[items.length - 1];
    title.textContent = items.length > 1 ? items.length + ' aktivitas baru' : 'Aktivitas baru';
    text.textContent = (last.nama_pelaku || last.pelaku) + ' · ' + (last.label || last.aksi);
    toast.hidden = false;
    window.clearTimeout(timer);
    timer = window.setTimeout(function () { toast.hidden = true; }, 8000);
  }

  function check() {
    if (checking || document.hidden) return;
    checking = true;
    fetch('?module=aktivitas_notif&after=' + encodeURIComponent(latestId), {
      credentials: 'same-origin',
      cache: 'no-store',
      headers: { 'Accept': 'application/json' }
    }).then(function (response) {
      if (!response.ok) throw new Error('HTTP ' + response.status);
      return response.json();
    }).then(function (result) {
      if (!result || result.ok !== true || !Array.isArray(result.items)) {
        throw new Error('Respons notifikasi aktivitas tidak valid.');
      }
      if (!result.items.length) return;

      result.items.forEach(function (item) {
        latestId = Math.max(latestId, parseInt(item.id, 10) || 0);
      });
      if (bell) bell.setAttribute('data-latest-id', String(latestId));
      document.body.setAttribute('data-activity-latest', String(latestId));
      unread += result.items.length;
      setBadge();
      show(result.items);
      if (typeof window.AbsenKuPutarSuaraNotifikasi === 'function') {
        window.AbsenKuPutarSuaraNotifikasi();
      }
    }).catch(function (error) {
      console.error('Polling notifikasi aktivitas gagal:', error);
    }).finally(function () {
      checking = false;
    });
  }

  if (close) close.addEventListener('click', function () { toast.hidden = true; });
  window.setInterval(check, 15000);
  document.addEventListener('visibilitychange', check);
})();
