/**
 * يضيف ترويسة عربية بعد <script setup> في Vue أو بداية ملفات JS.
 * تشغيل: node tools/add_arabic_vue_headers.cjs
 */
const fs = require('fs');
const path = require('path');

const root = path.join(__dirname, '..', 'resources', 'js');
const marker = '// اسم الملف:';

function walk(dir, out = []) {
    if (!fs.existsSync(dir)) return out;
    for (const name of fs.readdirSync(dir)) {
        const p = path.join(dir, name);
        const st = fs.statSync(p);
        if (st.isDirectory()) walk(p, out);
        else if (/\.(vue|js)$/.test(name)) out.push(p);
    }
    return out;
}

function describe(rel, basename) {
    if (rel.includes(`Pages${path.sep}Crud`)) return 'صفحة Inertia — CRUD عام';
    if (rel.includes(`Pages${path.sep}Auth`)) return 'صفحة مصادقة';
    if (rel.includes('Pages')) return 'صفحة Inertia';
    if (rel.includes('Layouts')) return 'تخطيط واجهة';
    if (rel.includes('Components')) return 'مكوّن Vue';
    if (rel.includes('composables')) return 'Composable مشترك';
    if (basename === 'app.js') return 'تهيئة تطبيق Vue/Inertia';
    if (basename === 'bootstrap.js') return 'تهيئة Axios وواجهات برمجية';
    return 'وحدة جافاسكربت';
}

const files = walk(root);
let n = 0;
for (const file of files) {
    let s = fs.readFileSync(file, 'utf8');
    if (s.includes(marker)) continue;
    const rel = path.relative(root, file);
    const basename = path.basename(file);
    const desc = describe(rel, basename);
    const block = `\n// =======================================\n// اسم الملف: ${basename}\n// الوصف: ${desc}\n// =======================================\n`;

    if (file.endsWith('.vue')) {
        const m = s.match(/<script\s+setup[^>]*>/m);
        if (m) {
            s = s.replace(m[0], m[0] + block);
            fs.writeFileSync(file, s);
            n++;
        }
    } else {
        if (s.startsWith('import ') || s.startsWith('/**')) {
            s = block.trimStart() + '\n' + s;
            fs.writeFileSync(file, s);
            n++;
        }
    }
}
console.log('Done, updated:', n);
