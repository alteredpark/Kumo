import re
import os
HERE=os.path.dirname(os.path.abspath(__file__))
src=open(os.path.join(HERE,'arr.src.css')).read()
A='html'; AL='html[style*="--pageBackground: #f5f7fa"]'
out=re.sub(r'(?m)(^|, )AL(?= body| \{)', lambda m:m.group(1)+AL, src)
out=re.sub(r'(?m)(^|, )A(?= body| \{)', lambda m:m.group(1)+A, out)
out=out.replace('/* ==== Sonarr, Radarr, Lidarr and Prowlarr ==== */\n','')
head='''/* Kumo theme for Chaptarr, by alteredpark: https://github.com/alteredpark/Kumo
   The same design as the Kumo theme for Sonarr, Radarr, Lidarr and Prowlarr (theme-park/kumo.css), in dark and light.
   Light follows Chaptarr's own setting (Settings > UI > Theme; Auto follows the device). Kumo palette: Void / Night / Slate
   frame and cards, Ice and Kumo blue, Volt for progress. */

/* Inter (the Kumo type). Not an @import: Chaptarr loads this stylesheet itself and treats a failed import as a broken page */
@font-face {
  font-family: "Inter";
  font-style: normal;
  font-weight: 400 700;
  font-display: swap;
  src: local("Inter"), url("https://fonts.gstatic.com/s/inter/v21/UcC73FwrK3iLTeHuS_nVMrMxCp50SjIa1ZL7.woff2") format("woff2");
  unicode-range: U+0000-00FF, U+0131, U+0152-0153, U+02BB-02BC, U+02C6, U+02DA, U+02DC, U+0304, U+0308, U+0329, U+2000-206F, U+20AC, U+2122, U+2191, U+2193, U+2212, U+2215, U+FEFF, U+FFFD;
}
'''
open(os.path.join(HERE,'..','..','chaptarr','kumo.css'),'w').write(head+out.lstrip())
