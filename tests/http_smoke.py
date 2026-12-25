import urllib.request, urllib.parse, urllib.error, http.cookiejar, re, json, os
base=os.environ.get('OTOBUS_TEST_URL', 'http://127.0.0.1:8030/').rstrip('/') + '/'
checks=[]
def client():return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
def request(c,page='',data=None):
 req=urllib.request.Request(base+page, None if data is None else urllib.parse.urlencode(data).encode())
 try:r=c.open(req)
 except urllib.error.HTTPError as e:r=e
 return r.status,r.read().decode('utf-8'),r.headers
def check(name,cond):
 assert cond,name
 checks.append(name)
def csrf(body):return re.search(r'name="csrf" value="([a-f0-9]+)"',body)[1]
guest=client();status,body,h=request(guest)
check('Ana sayfa 200',status==200)
check('CSP ve no-store', 'default-src' in h['Content-Security-Policy'] and 'no-store' in h['Cache-Control'])
check('Kaynak JSON HTTP ile acilamaz',request(guest,'database/ornek.json')[0]==404)
check('Yonetici erisimi misafire kapali',request(guest,'?sayfa=yonetim')[0]==403)
check('Satin alma oturum gerektirir',request(guest,'?sayfa=odeme')[0]==401)
check('CSRF olmadan POST reddedilir',request(guest,'?sayfa=giris-yap',{'eposta':'x'})[0]==403)
check('GET ile mutasyon reddedilir',request(guest,'?sayfa=yonetim-sil')[0]==405)
check('Baska bilet ID erisimi reddedilir',request(guest,'?sayfa=bilet&id=1')[0]==404)
check('Bilinmeyen rota 404',request(guest,'?sayfa=olmayan')[0]==404)
_,body,_=request(guest,'?sayfa=giris')
status,body,_=request(guest,'?sayfa=giris-yap',{'csrf':csrf(body),'eposta':'korunan@example.test','parola':'yanlis'})
check('Hatali giriste eposta korunur',status==401 and 'value="korunan@example.test"' in body)
_,body,_=request(guest,'?sayfa=kayit')
status,body,_=request(guest,'?sayfa=kayit-ol',{'csrf':csrf(body),'ad':'<script>alert(1)</script>','eposta':'bozuk','parola':'12345678'})
check('Form geri ciziminde XSS kacisi',status==422 and '&lt;script&gt;' in body and '<script>alert' not in body)
_,body,_=request(guest,'?sayfa=giris')
status,body,_=request(guest,'?sayfa=giris-yap',{'csrf':csrf(body),'eposta':'yolcu@otobusbilet.test','parola':'Yolcu2026!'})
check('Yolcu girisi',status==200 and 'Biletlerim' in body)
check('Yolcu yonetim yetkisi alamaz',request(guest,'?sayfa=yonetim')[0]==403)
status,body,_=request(guest,'?sayfa=koltuk-durum&sefer=1&binis=0&inis=2')
check('AJAX JSON ve kisisel veri sizintisi yok',status==200 and 'harita' in json.loads(body) and 'tc_ozeti' not in body and 'parola' not in body)
_,body,_=request(guest,'?sayfa=sorgu')
status,body,_=request(guest,'?sayfa=bilet-sorgula',{'csrf':csrf(body),'pnr':'DEMO01','tc':'12345678950'})
check('PNR TC sorgusu ve maskeli bilet',status==200 and '*********50' in body and 'DEMO01' in body)
admin=client();_,body,_=request(admin,'?sayfa=giris')
status,body,_=request(admin,'?sayfa=giris-yap',{'csrf':csrf(body),'eposta':'admin@otobusbilet.test','parola':'Yonetim2026!'})
check('Yonetici raporu',status==200 and 'Net gelir' in body)
for part in ['guzergahlar','otobusler','seferler']:
 status,body,_=request(admin,'?sayfa=yonetim&bolum='+part)
 check(part+' CRUD ekrani',status==200 and 'yonetim-sil' in body)
_,body,_=request(admin,'?sayfa=yonetim&bolum=otobusler')
status,body,_=request(admin,'?sayfa=yonetim-kaydet',{'csrf':csrf(body),'bolum':'otobusler','id':'0','plaka':'29 TST 8765','duzen':'2+1','sira':'99'})
check('Yonetim hatasinda alanlar korunur',status==422 and 'value="29 TST 8765"' in body)
_,body,_=request(admin,'?sayfa=yonetim&bolum=otobusler')
status,body,_=request(admin,'?sayfa=yonetim-kaydet',{'csrf':csrf(body),'bolum':'otobusler','id':'0','plaka':'29 TST 8765','duzen':'2+1','sira':'10'})
check('HTTP otobus ekleme',status==200 and '29 TST 8765' in body)
ids=re.findall(r'sayfa=yonetim&amp;bolum=otobusler&amp;id=(\d+)',body);newid=max(map(int,ids))
status,body,_=request(admin,'?sayfa=yonetim-sil',{'csrf':csrf(body),'bolum':'otobusler','id':newid})
check('HTTP otobus silme',status==200 and '29 TST 8765' not in body)
_,body,_=request(admin,'?sayfa=yonetim&bolum=seferler')
status,body,_=request(admin,'?sayfa=yonetim-sil',{'csrf':csrf(body),'bolum':'seferler','id':'1'})
check('Biletli sefer silme HTTP 409',status==409)
print(json.dumps({'passed':len(checks),'checks':checks},ensure_ascii=False,indent=2))

