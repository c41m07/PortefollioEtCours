import sharp from 'sharp';
for (const [source, target] of [['projetTD.png', 'todo'], ['360.jpg', 'museum']]) {
    await sharp(`src/asset/img/${source}`).resize({ width: 1400, height: 900, fit: 'inside', withoutEnlargement: true }).webp({ quality: 85 }).toFile(`public/images/${target}.webp`);
}
