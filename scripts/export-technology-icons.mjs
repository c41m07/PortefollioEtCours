import * as icons from 'simple-icons';
import { mkdir, writeFile } from 'node:fs/promises';
const slugs = ['php', 'symfony', 'html5', 'css', 'javascript', 'stimulus', 'mysql', 'doctrine', 'bootstrap', 'sass', 'git', 'phpstorm', 'composer', 'webpack', 'mariadb', 'postgresql', 'docker', 'sqlite', 'mongodb'];
await mkdir('public/icons/brands', { recursive: true });
const attribution=[];
for(const slug of slugs) {
    const icon=Object.values(icons).find(value=>value?.slug===slug);
    if(!icon) throw new Error(`Missing icon: ${slug}`);
    const color = { symfony: 'F5F5FA', phpstorm: 'E5D6FF', composer: 'D5B890', mysql: '78B5D1', mariadb: 'E8F0F2', sqlite: '8BC9E8' }[slug] || icon.hex;
    await writeFile(`public/icons/brands/${slug}.svg`, icon.svg.replace('<svg ', `<svg fill="#${color}" `));
    attribution.push({title:icon.title,slug,source:icon.source,license:icon.license?.type || 'CC0-1.0',hex:icon.hex});
}
await writeFile('public/icons/brands/ATTRIBUTION.json',JSON.stringify(attribution,null,2)+'\n');
