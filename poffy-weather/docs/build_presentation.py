"""Build the repository's presentation PDF. Requires reportlab and Pillow."""
from pathlib import Path
from reportlab.pdfgen import canvas
from reportlab.lib.colors import HexColor
from reportlab.lib.utils import ImageReader
from reportlab.platypus import Paragraph
from reportlab.lib.styles import ParagraphStyle
ROOT=Path(__file__).resolve().parents[1]
OUT=ROOT/'output/pdf/poffy-presentation.pdf'
OUT.parent.mkdir(parents=True,exist_ok=True)
c=canvas.Canvas(str(OUT),pagesize=(960,540))
c.setTitle('Poffy: weather learning for Cagayan')
INK=HexColor('#252445');PAPER=HexColor('#faf7f0');PURPLE=HexColor('#4d40a2');MUTED=HexColor('#5d5c6b')
style=ParagraphStyle('body',fontName='Helvetica',fontSize=23,leading=33,textColor=INK)
def text(value,x,y,width=840,size=23,color=INK):
 st=ParagraphStyle('t',parent=style,fontSize=size,leading=size*1.35,textColor=color)
 p=Paragraph(value,st);w,h=p.wrap(width,400);assert y-h>=54,(value,y,h);p.drawOn(c,x,y-h);return y-h

def begin(title,n):
 c.setFillColor(PAPER);c.rect(0,0,960,540,fill=1,stroke=0)
 c.setFillColor(PURPLE);c.setFont('Helvetica',12);c.drawString(52,500,'POFFY / CAGAYAN WEATHER CLUB')
 text(title,52,462,size=34)
 c.setFillColor(MUTED);c.setFont('Helvetica',11);c.drawString(52,25,'Educational prototype / December 6, 2026');c.drawRightString(908,25,str(n))
def finish(source=''):
 if source:
  c.setFillColor(MUTED);c.setFont('Helvetica',10);c.drawString(52,48,source)
 c.showPage()
def photo(name,x,y,w,h,rotate=False):
 c.saveState();path=c.beginPath();path.rect(x,y,w,h);c.clipPath(path,stroke=0)
 if rotate:
  c.translate(2*x+w,2*y+h);c.rotate(180)
 img=ImageReader(str(ROOT/'public/images/ranks'/name));iw,ih=img.getSize();scale=max(w/iw,h/ih)
 c.drawImage(img,x+(w-iw*scale)/2,y+(h-ih*scale)/2,width=iw*scale,height=ih*scale,mask='auto');c.restoreState()
begin('Poffy',1)
text('Learn your locality’s weather',52,370,width=395,size=35)
text('A cat-themed quiz for Cagayan.<br/>Historical evidence meets the latest local weather update.',52,250,width=360,size=23)
photo('weather-guardian.jpeg',480,0,480,540)
finish()
begin('Weather numbers need context',2)
text('Daily rainfall does not confirm a flood.<br/><br/>A local gust does not establish cyclone landfall.<br/><br/>Air temperature alone does not provide heat index.',52,375,width=840)
finish('Sources: PAGASA heat-index guidance and warning legends. See docs/API-AND-GUIDANCE.md.')
begin('Five years across 29 localities',3)
for x,value,label in [(52,'52,954','daily archive records'),(365,'29','Cagayan localities'),(678,'2021-2025','historical window')]:
 text(value,x,362,width=265,size=42,color=PURPLE);text(label,x,290,width=265,size=20)
text('Open-Meteo reanalysis estimates provide dated context.<br/>Each locality has 1,826 daily records in the local database.',52,185,size=23)
finish('Source: local archive audit, docs/verification.json. Open-Meteo Historical Weather API.')
begin('One round, two weather perspectives',4)
text('7 historical questions',52,365,width=380,size=30,color=PURPLE)
text('Dated archive records.<br/>Temperature, rain, wind and evidence interpretation.',52,295,width=380)
text('3 latest-weather questions',510,365,width=400,size=30,color=PURPLE)
text('A fresh request when play starts.<br/>A saved timestamp keeps resumed questions consistent.',510,295,width=380)
finish('Sources: Open-Meteo historical and forecast API documentation.')
begin('Closer answers earn more points',5)
for y,label,points in [(375,'Exact','85-99'),(310,'Close','60-79'),(245,'Partial','35-54'),(180,'Farther away','11-29')]:
 text(label,52,y,width=380,size=25);text(points,510,y,width=350,size=29,color=PURPLE)
text('Values vary by round and stay fixed after generation.',52,105,size=18)
finish('Numerical error or authored credit determines order. Results separate raw points from accuracy.')
begin('Aaron Clerf requires every answer exact',6)
items=[('little-learner.jpg','Little Learner','0+',False),('curious-kitten.jpg','Curious Kitten','40+',True),('weather-explorer.jpeg','Weather Explorer','60+',False),('aaron-clerf.jpg','Aaron Clerf','100',False)]
for i,(name,label,score,rotate) in enumerate(items):
 x=52+i*224;photo(name,x,195,184,170,rotate);text(label,x,177,width=205,size=19);text(score,x,140,width=205,size=22,color=PURPLE)
text('Weather Guardian: 80+ (the cat on the cover).',52,87,size=18)
finish('Rank score = earned / possible points, rounded down to a percentage. Photos supplied by the user.')
begin('Tests protect the saved round',7)
text('89 automated tests pass.',52,370,size=36,color=PURPLE)
text('Checks cover grading, guest ownership, duplicate submissions,<br/>API failures and Philippine midnight expiry.<br/><br/>The archive audit verifies coverage for all 29 localities.',52,280,size=23)
text('Browser visual review and participant UAT remain pending.',52,115,size=18)
finish('Sources: automated test suite and docs/verification.json. No production load certification is claimed.')
begin('Demonstrate the full learning loop',8)
text('Choose Aparri and start a round.<br/><br/>Show historical and latest-weather questions.<br/><br/>Finish to reveal the earned cat and sourced local fun facts.<br/><br/>Replay to request the next current-weather update.',52,375,size=23)
finish('Demo guide: docs/DEMO-AND-UAT.md. GitHub update only. No hosted deployment, as requested.')
c.save();print(OUT)
