const BASE_URL = 'http://127.0.0.1:8888/mercato/backend/index.php';

async function request(method, path, body) {
  const options = {
    method: method,
    credentials: 'include',
    headers: { 'Content-Type': 'application/json' },
  };
  if (body) options.body = JSON.stringify(body);
  const res  = await fetch(BASE_URL + path, options);
  const data = await res.json();
  if (!res.ok) throw new Error(data.error || 'Erreur serveur');
  return data;
}

var authAPI = {
  register: function(body) { return request('POST', '/auth', body); },
  login:    function(body) { return request('POST', '/auth/login', body); },
  logout:   function()     { return request('POST', '/auth/logout'); },
  me:       function()     { return request('GET',  '/auth/me'); },
};

var annoncesAPI = {
  list:  function(params) { return request('GET', '/annonces?' + new URLSearchParams(params || {})); },
  get:   function(id)     { return request('GET', '/annonces/' + id); },
  store: function(body)   { return request('POST', '/annonces', body); },
};

var encheresAPI = {
  list:   function(params) { return request('GET', '/encheres?' + new URLSearchParams(params || {})); },
  get:    function(id)     { return request('GET', '/encheres/' + id); },
  offrir: function(id, body) { return request('POST', '/encheres/' + id + '/offrir', body); },
};

var negociationsAPI = {
  create:   function(body)     { return request('POST', '/negociations', body); },
  get:      function(id)       { return request('GET', '/negociations/' + id); },
  repondre: function(id, body) { return request('POST', '/negociations/' + id + '/repondre', body); },
};

var panierAPI = {
  get:     function()    { return request('GET', '/panier'); },
  add:     function(body){ return request('POST', '/panier', body); },
  remove:  function(id)  { return request('DELETE', '/panier/' + id); },
  valider: function()    { return request('POST', '/panier/valider'); },
};

var notifsAPI = {
  list:          function() { return request('GET', '/notifications'); },
  marquerToutes: function() { return request('PUT', '/notifications/lire-tout'); },
};

function getUser() {
  try { return JSON.parse(localStorage.getItem('mn_user')); } catch(e) { return null; }
}
function setUser(user) {
  if (user) localStorage.setItem('mn_user', JSON.stringify(user));
  else localStorage.removeItem('mn_user');
}
function getParams() {
  return Object.fromEntries(new URLSearchParams(window.location.search));
}
function redirect(url) {
  window.location.href = url;
}
function formatTimer(dateFin) {
  var diff = new Date(dateFin) - new Date();
  if (diff <= 0) return 'Terminee';
  var h = Math.floor(diff / 3600000);
  var m = Math.floor((diff % 3600000) / 60000);
  var s = Math.floor((diff % 60000) / 1000);
  if (h >= 24) return Math.floor(h/24) + 'j ' + (h%24) + 'h';
  return String(h).padStart(2,'0') + ':' + String(m).padStart(2,'0') + ':' + String(s).padStart(2,'0');
}
function parseModes(modes) {
  if (!modes) return [];
  if (Array.isArray(modes)) return modes;
  return modes.split(',').filter(Boolean);
}