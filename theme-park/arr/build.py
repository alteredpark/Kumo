import re
import os
HERE=os.path.dirname(os.path.abspath(__file__))
K=os.path.join(HERE,'..','kumo.css')
src=open(os.path.join(HERE,'arr.src.css')).read()
HAS=':has(> body > link:is([href*="/base/sonarr/"], [href*="/base/radarr/"], [href*="/base/lidarr/"], [href*="/base/prowlarr/"]))'
A='html'+HAS; AL='html[style*="--pageBackground: #f5f7fa"]'+HAS
out=re.sub(r'(?m)(^|, )AL(?= body| \{)', lambda m:m.group(1)+AL, src)
out=re.sub(r'(?m)(^|, )A(?= body| \{)', lambda m:m.group(1)+A, out)
s=open(K).read()
S='/* ==== Sonarr, Radarr, Lidarr and Prowlarr ==== */'; E='/* ==== end of Sonarr, Radarr, Lidarr and Prowlarr ==== */'
if S in s: s=s[:s.index(S)]+s[s.index(E)+len(E):].lstrip('\n')   # the block and the blank lines after it
s=s.rstrip('\n')+'\n\n'+out.rstrip()+'\n'+E+'\n'   # the block goes at the end of the file
open(K,'w').write(s)
print(out.count(A), out.count(AL))
