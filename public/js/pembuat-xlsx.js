// File: public/js/pembuat-xlsx.js
// Pembuat file Excel (.xlsx) tanpa pustaka luar: judul, header berwarna, lebar kolom,
// garis tabel, filter, panel beku, dan pengaturan cetak.
//
// Pemakaian:
//   const blob = buatFileXlsx({
//       judul: "Daftar ...", subjudul: "...", namaSheet: "Data",
//       kolom: [{ judul: "No", lebar: 6, tipe: "tengah" }, { judul: "Nama", lebar: 30, tipe: "teks" }, { judul: "Nilai", lebar: 12, tipe: "angka" }],
//       baris: [[1, "A", 1.5], ...],
//       bekuKolom: 2   // (opsional) jumlah kolom di kiri yang ikut membeku saat tabel digulir ke samping
//   });
//   unduhFileXlsx(blob, "nama-file");   // mengunduh sebagai nama-file-TANGGAL.xlsx

const NAMA_BULAN = ["Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];

function tanggalIndonesia(d = new Date()) {
    return `${d.getDate()} ${NAMA_BULAN[d.getMonth()]} ${d.getFullYear()}`;
}

const XLSX_BARIS_HEADER = 4; // baris 1 judul, baris 2 subjudul, baris 3 kosong, baris 4 header tabel

function xmlAman(teks) {
    return String(teks === null || teks === undefined ? "" : teks)
        .replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/g, "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;");
}

function hurufKolom(indeks) {
    let n = indeks + 1;
    let hasil = "";
    while (n > 0) {
        const sisa = (n - 1) % 26;
        hasil = String.fromCharCode(65 + sisa) + hasil;
        n = Math.floor((n - 1) / 26);
    }
    return hasil;
}

function selTeks(ref, nilai, gaya) {
    // Teks disimpan sebagai teks biasa (bukan rumus), jadi aman walau diawali "="
    return `<c r="${ref}" s="${gaya}" t="inlineStr"><is><t xml:space="preserve">${xmlAman(nilai)}</t></is></c>`;
}

function selAngka(ref, nilai, gaya) {
    const angka = (nilai === null || nilai === undefined || String(nilai).trim() === "") ? NaN : Number(nilai);
    if (!Number.isFinite(angka)) return selTeks(ref, nilai, gaya);
    return `<c r="${ref}" s="${gaya}"><v>${angka}</v></c>`;
}

function rapikanNamaSheet(nama) {
    const bersih = String(nama || "Data").replace(/[\[\]:*?\/\\']/g, " ").trim().slice(0, 31);
    return bersih || "Data";
}

// Indeks gaya (cellXfs) pada styles.xml di bawah: [biasa, zebra]
const GAYA_DATA = { teks: [4, 7], tengah: [5, 8], angka: [6, 9] };

function susunStylesXml() {
    const batas = '<border><left style="thin"><color rgb="FFE2E8F0"/></left><right style="thin"><color rgb="FFE2E8F0"/></right><top style="thin"><color rgb="FFE2E8F0"/></top><bottom style="thin"><color rgb="FFE2E8F0"/></bottom><diagonal/></border>';
    return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
        '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' +
        '<numFmts count="1"><numFmt numFmtId="164" formatCode="0.000000"/></numFmts>' +
        '<fonts count="4">' +
        '<font><sz val="11"/><color rgb="FF1E293B"/><name val="Calibri"/><family val="2"/></font>' +
        '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/></font>' +
        '<font><b/><sz val="15"/><color rgb="FF0F172A"/><name val="Calibri"/><family val="2"/></font>' +
        '<font><sz val="10"/><color rgb="FF64748B"/><name val="Calibri"/><family val="2"/></font>' +
        '</fonts>' +
        '<fills count="4">' +
        '<fill><patternFill patternType="none"/></fill>' +
        '<fill><patternFill patternType="gray125"/></fill>' +
        '<fill><patternFill patternType="solid"><fgColor rgb="FF059669"/><bgColor indexed="64"/></patternFill></fill>' +
        '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/><bgColor indexed="64"/></patternFill></fill>' +
        '</fills>' +
        '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>' + batas + '</borders>' +
        '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' +
        '<cellXfs count="10">' +
        '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' +
        '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>' +
        '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>' +
        '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>' +
        '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>' +
        '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' +
        '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' +
        '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>' +
        '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' +
        '<xf numFmtId="164" fontId="0" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>' +
        '</cellXfs>' +
        '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>' +
        '</styleSheet>';
}

// Panel beku: baris judul+header selalu terlihat; opsional beberapa kolom kiri ikut membeku
function susunPanelBeku(opsi) {
    const beku = Math.max(0, Math.min(Number(opsi.bekuKolom) || 0, opsi.kolom.length - 1));
    const baris = XLSX_BARIS_HEADER + 1;
    if (beku === 0) {
        return `<pane ySplit="${XLSX_BARIS_HEADER}" topLeftCell="A${baris}" activePane="bottomLeft" state="frozen"/>` +
            `<selection pane="bottomLeft" activeCell="A${baris}" sqref="A${baris}"/>`;
    }
    const sel = `${hurufKolom(beku)}${baris}`;
    return `<pane xSplit="${beku}" ySplit="${XLSX_BARIS_HEADER}" topLeftCell="${sel}" activePane="bottomRight" state="frozen"/>` +
        `<selection pane="topRight" activeCell="${hurufKolom(beku)}1" sqref="${hurufKolom(beku)}1"/>` +
        `<selection pane="bottomLeft" activeCell="A${baris}" sqref="A${baris}"/>` +
        `<selection pane="bottomRight" activeCell="${sel}" sqref="${sel}"/>`;
}

function susunSheetXml(opsi) {
    const kolom = opsi.kolom;
    const baris = opsi.baris || [];
    const n = kolom.length;
    const terakhir = hurufKolom(n - 1);
    const barisTerakhir = XLSX_BARIS_HEADER + baris.length;

    let xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
        '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' +
        '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>' +
        `<dimension ref="A1:${terakhir}${barisTerakhir}"/>` +
        '<sheetViews><sheetView showGridLines="0" workbookViewId="0">' + susunPanelBeku(opsi) + '</sheetView></sheetViews>' +
        '<sheetFormatPr defaultRowHeight="18"/>' +
        '<cols>' + kolom.map((k, i) => `<col min="${i + 1}" max="${i + 1}" width="${Number(k.lebar) || 14}" customWidth="1"/>`).join("") + '</cols>' +
        '<sheetData>';

    xml += `<row r="1" ht="28" customHeight="1">${selTeks("A1", opsi.judul || "", 1)}</row>`;
    xml += `<row r="2" ht="20" customHeight="1">${selTeks("A2", opsi.subjudul || "", 2)}</row>`;
    xml += `<row r="${XLSX_BARIS_HEADER}" ht="26" customHeight="1">` +
        kolom.map((k, i) => selTeks(`${hurufKolom(i)}${XLSX_BARIS_HEADER}`, k.judul, 3)).join("") + '</row>';

    baris.forEach((data, r) => {
        const noBaris = XLSX_BARIS_HEADER + 1 + r;
        const zebra = r % 2 === 1 ? 1 : 0;
        xml += `<row r="${noBaris}">` + kolom.map((k, i) => {
            const gaya = (GAYA_DATA[k.tipe] || GAYA_DATA.teks)[zebra];
            const ref = `${hurufKolom(i)}${noBaris}`;
            // Angka disimpan sebagai angka sungguhan (nomor urut rata tengah juga), bukan teks
            const sebagaiAngka = k.tipe === "angka" || (k.tipe === "tengah" && typeof data[i] === "number");
            return sebagaiAngka ? selAngka(ref, data[i], gaya) : selTeks(ref, data[i], gaya);
        }).join("") + '</row>';
    });

    xml += '</sheetData>' +
        `<autoFilter ref="A${XLSX_BARIS_HEADER}:${terakhir}${barisTerakhir}"/>` +
        `<mergeCells count="2"><mergeCell ref="A1:${terakhir}1"/><mergeCell ref="A2:${terakhir}2"/></mergeCells>` +
        '<pageMargins left="0.5" right="0.5" top="0.75" bottom="0.75" header="0.3" footer="0.3"/>' +
        '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>' +
        '</worksheet>';
    return xml;
}

// ===== ZIP sederhana (tanpa kompresi) =====
let TABEL_CRC = null;
function crc32(bytes) {
    if (!TABEL_CRC) {
        TABEL_CRC = new Uint32Array(256);
        for (let i = 0; i < 256; i++) {
            let c = i;
            for (let k = 0; k < 8; k++) c = (c & 1) ? (0xEDB88320 ^ (c >>> 1)) : (c >>> 1);
            TABEL_CRC[i] = c >>> 0;
        }
    }
    let crc = 0xFFFFFFFF;
    for (let i = 0; i < bytes.length; i++) crc = TABEL_CRC[(crc ^ bytes[i]) & 0xFF] ^ (crc >>> 8);
    return (crc ^ 0xFFFFFFFF) >>> 0;
}

function buatZip(berkas) {
    const enc = new TextEncoder();
    const sekarang = new Date();
    const waktuDos = (sekarang.getHours() << 11) | (sekarang.getMinutes() << 5) | Math.floor(sekarang.getSeconds() / 2);
    const tanggalDos = ((Math.max(sekarang.getFullYear(), 1980) - 1980) << 9) | ((sekarang.getMonth() + 1) << 5) | sekarang.getDate();

    const bagian = [];
    const pusat = [];
    let posisi = 0;

    berkas.forEach(f => {
        const nama = enc.encode(f.nama);
        const isi = enc.encode(f.isi);
        const crc = crc32(isi);

        const lokal = new DataView(new ArrayBuffer(30));
        lokal.setUint32(0, 0x04034b50, true);
        lokal.setUint16(4, 20, true);
        lokal.setUint16(6, 0x0800, true); // nama file UTF-8
        lokal.setUint16(8, 0, true);      // tanpa kompresi
        lokal.setUint16(10, waktuDos, true);
        lokal.setUint16(12, tanggalDos, true);
        lokal.setUint32(14, crc, true);
        lokal.setUint32(18, isi.length, true);
        lokal.setUint32(22, isi.length, true);
        lokal.setUint16(26, nama.length, true);
        lokal.setUint16(28, 0, true);
        bagian.push(new Uint8Array(lokal.buffer), nama, isi);

        const dir = new DataView(new ArrayBuffer(46));
        dir.setUint32(0, 0x02014b50, true);
        dir.setUint16(4, 20, true);
        dir.setUint16(6, 20, true);
        dir.setUint16(8, 0x0800, true);
        dir.setUint16(10, 0, true);
        dir.setUint16(12, waktuDos, true);
        dir.setUint16(14, tanggalDos, true);
        dir.setUint32(16, crc, true);
        dir.setUint32(20, isi.length, true);
        dir.setUint32(24, isi.length, true);
        dir.setUint16(28, nama.length, true);
        dir.setUint32(42, posisi, true);
        pusat.push(new Uint8Array(dir.buffer), nama);

        posisi += 30 + nama.length + isi.length;
    });

    const ukuranPusat = pusat.reduce((t, b) => t + b.length, 0);
    const akhir = new DataView(new ArrayBuffer(22));
    akhir.setUint32(0, 0x06054b50, true);
    akhir.setUint16(8, berkas.length, true);
    akhir.setUint16(10, berkas.length, true);
    akhir.setUint32(12, ukuranPusat, true);
    akhir.setUint32(16, posisi, true);

    const semua = bagian.concat(pusat, [new Uint8Array(akhir.buffer)]);
    const total = semua.reduce((t, b) => t + b.length, 0);
    const hasil = new Uint8Array(total);
    let offset = 0;
    semua.forEach(b => { hasil.set(b, offset); offset += b.length; });
    return hasil;
}

// Mengembalikan byte file .xlsx
function buatBytesXlsx(opsi) {
    const namaSheet = rapikanNamaSheet(opsi.namaSheet);
    const n = opsi.kolom.length;
    const barisTerakhir = XLSX_BARIS_HEADER + (opsi.baris || []).length;
    const terakhir = hurufKolom(n - 1);

    const berkas = [
        { nama: "[Content_Types].xml", isi: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' +
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' +
            '<Default Extension="xml" ContentType="application/xml"/>' +
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' +
            '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' +
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' +
            '</Types>' },
        { nama: "_rels/.rels", isi: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' +
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' +
            '</Relationships>' },
        { nama: "xl/workbook.xml", isi: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
            '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' +
            '<bookViews><workbookView/></bookViews>' +
            `<sheets><sheet name="${xmlAman(namaSheet)}" sheetId="1" r:id="rId1"/></sheets>` +
            '<definedNames>' +
            `<definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">'${xmlAman(namaSheet)}'!$A$${XLSX_BARIS_HEADER}:$${terakhir}$${barisTerakhir}</definedName>` +
            `<definedName name="_xlnm.Print_Titles" localSheetId="0">'${xmlAman(namaSheet)}'!$${XLSX_BARIS_HEADER}:$${XLSX_BARIS_HEADER}</definedName>` +
            '</definedNames>' +
            '</workbook>' },
        { nama: "xl/_rels/workbook.xml.rels", isi: '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' +
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' +
            '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' +
            '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' +
            '</Relationships>' },
        { nama: "xl/styles.xml", isi: susunStylesXml() },
        { nama: "xl/worksheets/sheet1.xml", isi: susunSheetXml(opsi) }
    ];
    return buatZip(berkas);
}

function buatFileXlsx(opsi) {
    return new Blob([buatBytesXlsx(opsi)], { type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" });
}

// Mengunduh Blob xlsx sebagai "<namaDasar>-YYYY-MM-DD.xlsx"
function unduhFileXlsx(blob, namaDasar) {
    const t = new Date();
    const tanggal = `${t.getFullYear()}-${String(t.getMonth() + 1).padStart(2, "0")}-${String(t.getDate()).padStart(2, "0")}`;
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = `${namaDasar}-${tanggal}.xlsx`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}