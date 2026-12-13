const test = require("node:test");
const assert = require("node:assert/strict");
const catalog = require("../assets/catalog.js");
const rules = require("../assets/rules.js");
globalThis.PBDCatalog = catalog;
globalThis.PBDRules = rules;
require("../assets/app.js");
const planner = globalThis.PBDApp;

function validPlan() {
  const plan = rules.emptyPlan();
  Object.assign(plan.identitas, {
    kelompok: "Kelompok Uji",
    kelas: "MI 3A",
    judulWeb: "SkillBridge",
    pengguna: "Mahasiswa dan administrator",
    deskripsiWeb: "SkillBridge adalah platform jejaring akademik mahasiswa Politeknik Negeri Lampung untuk berbagi karya dan membangun kolaborasi kampus."
  });
  plan.identitas.anggota = [
    { nama: "Ketua Uji", nim: "123456789" },
    { nama: "Anggota Uji", nim: "123456790" },
    { nama: "", nim: "" }
  ];
  plan.rancangan.halaman = Array.from({ length: catalog.RULES.halamanMin }, (_, i) => ({ nama: `Halaman ${i + 1}`, fungsi: "Mengelola alur utama pengguna.", peran: "Mahasiswa" }));
  plan.rancangan.tabel = Array.from({ length: catalog.RULES.tabelMin }, (_, i) => ({ nama: `Tabel ${i + 1}`, deskripsi: "Menyimpan data aplikasi.", kolom: "id, nama, waktu" }));
  plan.fitur = {};
  const target = { 10: 62, 11: 62, 12: 62, 13: 62, 14: 62, 15: 62, 16: 26 };
  const cap = { 10: 75, 11: 75, 12: 75, 13: 75, 14: 75, 15: 75, 16: 30 };
  const load = Object.fromEntries(catalog.WEEKS.map(week => [week, 0]));
  const ordered = [...catalog.FEATURES].sort((a, b) =>
    (a.minggu[1] - a.minggu[0]) - (b.minggu[1] - b.minggu[0]) ||
    b.poin - a.poin ||
    a.id.localeCompare(b.id)
  );
  ordered.forEach((feature, index) => {
    const choices = catalog.WEEKS
      .filter(week => week >= feature.minggu[0] && week <= feature.minggu[1] && load[week] + feature.poin <= cap[week])
      .sort((a, b) => (load[a] + feature.poin) / target[a] - (load[b] + feature.poin) / target[b] || load[a] - load[b]);
    assert.ok(choices.length, `no valid week for feature ${feature.id}`);
    const week = choices[0];
    const owner = index % 2;
    load[week] += feature.poin;
    plan.fitur[feature.id] = {
      on: true,
      owner,
      minggu: week,
      catatan: feature.poin >= 3 ? "Rancang alur, batasi akses, uji hasil, dan siapkan bukti demonstrasi." : ""
    };
  });
  plan.timeline.mulai = "2026-03-02";
  for (const week of catalog.WEEKS) {
    const activities = catalog.FEATURES
      .filter(feature => feature.poin >= 3 && plan.fitur[feature.id].minggu === week)
      .map(feature => ({
        fitur: feature.id,
        pj: plan.fitur[feature.id].owner,
        uraian: "Kelompok mengimplementasikan dan menguji fitur kompleks secara terukur dengan data uji penerimaan.",
        keluaran: "Fitur teruji dan bukti pengujian"
      }));
    while (activities.length < (week === 16 ? 2 : 3)) {
      activities.push({
        fitur: "",
        pj: 0,
        uraian: "Kelompok menyiapkan integrasi modul dan mengevaluasi hasil kerja.",
        keluaran: "Catatan integrasi selesai"
      });
    }
    plan.timeline.minggu[week] = {
      target: week === 16 ? "Mendemonstrasikan alur utama dan memvalidasi kriteria penerimaan sistem secara menyeluruh dalam sesi demo." : "Menyelesaikan modul, integrasi, dan pengujian target minggu ini secara terukur.",
      risiko: "Risiko integrasi lintas modul dimitigasi melalui pengujian rutin dan tinjauan kode.",
      bukti: "Rekaman demo, laporan uji, dan kode sumber.",
      kegiatan: activities
    };
  }
  const featured = catalog.FEATURES.find(feature => feature.poin >= 3);
  plan.unggulan = {
    fitur: featured.id,
    deskripsi: "Fitur ini berdampak bagi mahasiswa, mengintegrasikan aturan akses, dan dibuktikan melalui pengujian penerimaan serta demonstrasi langsung dengan data uji yang dapat diulang oleh dosen dan anggota kelompok."
  };
  plan.deklarasi = true;
  return plan;
}

test("catalogue declares 170 features across 13 categories", () => {
  assert.equal(catalog.FEATURES.length, 170);
  assert.equal(catalog.CATEGORIES.length, 13);
});

test("each category's required selection count is based on its features", () => {
  const counted = catalog.CATEGORIES.map(category => {
    const features = catalog.FEATURES.filter(feature => feature.kategori === category.id);
    assert.ok(features.length > 0, `empty category: ${category.id}`);
    return catalog.minPerTab(category.id);
  });

  assert.equal(counted.reduce((sum, count) => sum + count, 0), 151);
});

test("empty plan fails required identity, feature-selection, and timeline checks", () => {
  const result = rules.validate(rules.emptyPlan(), catalog);

  assert.equal(result.total, 10);
  assert.equal(result.final, false);
  for (const id of ["identitas", "tab", "anggota", "minggu", "timeline", "unggulan"]) {
    assert.equal(result.checks.find(check => check.id === id).passed, false, `${id} must be incomplete`);
  }
});

test("SkillBridge project blueprint meets the page and table minimums", () => {
  const counts = planner.getBlueprintCounts();

  assert.ok(counts.pages >= catalog.RULES.halamanMin);
  assert.ok(counts.tables >= catalog.RULES.tabelMin);
});

test("a complete contract can satisfy all ten validation rules", () => {
  const result = rules.validate(validPlan());

  assert.equal(result.final, true, result.checks.filter(check => !check.passed).map(check => `${check.id}: ${check.detail}`).join("\n"));
});
