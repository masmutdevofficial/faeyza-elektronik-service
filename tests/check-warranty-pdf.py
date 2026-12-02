"""Check exported invoice PDFs. Fixtures are synthetic, no production database is read."""
import json,re
from pathlib import Path
from pypdf import PdfReader
base=Path(__file__).parent/'artifacts'
cases={item['name']:item for item in json.loads((base/'warranty-cases.json').read_text())}
results=[]
def check(name,ok):
    results.append({'name':name,'status':'PASS' if ok else 'FAIL'})
    print(('PASS ' if ok else 'FAIL ')+name)
for name in ['active','last-day','expired','none','nonfinal-8','long-active']:
    doc=PdfReader(base/f'warranty-{name}.pdf')
    text=re.sub(r'\s+',' ',' '.join(page.extract_text() or '' for page in doc.pages))
    expected=cases[name]['expected']
    check('34 PDF catatan '+name,expected in text if expected else 'Masa garansi' not in text)
    check('34 PDF A4 '+name,all(abs(float(page.mediabox.width)-595.28)<2 and abs(float(page.mediabox.height)-841.89)<2 for page in doc.pages))
    check('34 PDF tidak mencetak toolbar '+name,all(label not in text for label in ['Hapus Nota Service','Cetak Nota Service','Detail servis','Cetak lewat menu browser']))
    check('34 PDF identitas dan footer '+name,'Faeyza Elektronik Service' in text and 'Dokumen ini diterbitkan' in text)
    check('34 PDF panjang halaman '+name,len(doc.pages)>1 if name=='long-active' else len(doc.pages)==1)
    if name=='long-active':check('34 PDF teks panjang tidak terpotong',all(re.search(r'AKHIR-\s*'+field,text) for field in ['ADDRESS','COMPLAINT','NOTES','TECHNICIAN_NOTES']))
(base/'warranty-pdf-results.json').write_text(json.dumps({'results':results,'pass':sum(r['status']=='PASS' for r in results),'fail':sum(r['status']=='FAIL' for r in results)},indent=2))
raise SystemExit(any(r['status']=='FAIL' for r in results))
