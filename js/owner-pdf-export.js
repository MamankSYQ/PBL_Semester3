(() => {
  "use strict";

  const button = document.querySelector("[data-owner-pdf]");
  const main = document.querySelector("main.dashboard-main");
  if (!button || !main) return;

  const body = document.body;
  const reportType = button.dataset.ownerPdf;
  const reportTitles = {
    transactions: "Laporan Transaksi",
    employees: "Laporan Karyawan",
    finance: "Laporan Keuangan",
  };

  const getSelectedText = (selector) => {
    const element = document.querySelector(selector);
    if (!element) return "";
    const option = element.selectedOptions?.[0];
    return String(option?.textContent || element.value || "").trim();
  };

  const getPeriod = () => {
    if (reportType === "transactions") {
      const period = getSelectedText("#owner-report-period") || "Semua";
      const query = document.querySelector("#owner-report-search")?.value.trim();
      return query ? `${period} · Pencarian: ${query}` : period;
    }

    if (reportType === "finance") {
      const month = getSelectedText("#owner-finance-month");
      const year = getSelectedText("#owner-finance-year");
      return [month, year].filter(Boolean).join(" ") || "Semua periode";
    }

    const month = getSelectedText("#owner-employee-month");
    const year = getSelectedText("#owner-employee-year");
    const attendancePeriod = [month, year].filter(Boolean).join(" ");
    const payrollPeriod = document.querySelector("#owner-payroll-section [data-period-label]")?.textContent.trim();
    return [attendancePeriod ? `Rekap kehadiran: ${attendancePeriod}` : "Rekap kehadiran", payrollPeriod ? `Penggajian: ${payrollPeriod.replace(/^Menampilkan:\s*/i, "")}` : ""]
      .filter(Boolean).join(" | ");
  };

  let printHeading = document.querySelector("#owner-print-heading");
  if (!printHeading) {
    printHeading = document.createElement("header");
    printHeading.id = "owner-print-heading";
    printHeading.className = "owner-print-heading";
    const brand = document.createElement("div");
    brand.className = "owner-print-brand";
    brand.textContent = "WASHUP · MAJU BERSAMA CAR WASH 2";
    const title = document.createElement("h1");
    title.id = "owner-print-title";
    const period = document.createElement("p");
    period.id = "owner-print-period";
    const generated = document.createElement("p");
    generated.id = "owner-print-generated";
    printHeading.append(brand, title, period, generated);
    main.prepend(printHeading);
  }

  let originalDocumentTitle = document.title;

  button.addEventListener("click", () => {
    // Apply the currently selected month/year before printing so the PDF
    // matches the data currently requested by the Owner.
    if (reportType === "finance") {
      document.querySelector("#owner-finance-apply")?.click();
    } else if (reportType === "employees") {
      document.querySelector("#owner-employee-apply")?.click();
    }

    const title = reportTitles[reportType] || "Laporan WASHUP";
    const period = getPeriod();
    const now = new Date();

    document.querySelector("#owner-print-title").textContent = title;
    document.querySelector("#owner-print-period").textContent = `Periode: ${period}`;
    document.querySelector("#owner-print-generated").textContent = `Dicetak pada: ${now.toLocaleString("id-ID", { dateStyle: "long", timeStyle: "short" })}`;

    originalDocumentTitle = document.title;
    document.title = `WASHUP - ${title}`;
    body.classList.add("owner-printing");

    // Browser menyediakan dialog cetak; pilih "Save as PDF" untuk mengunduh PDF.
    window.print();
  });

  const finishPrint = () => {
    body.classList.remove("owner-printing");
    document.title = originalDocumentTitle;
  };
  window.addEventListener("afterprint", finishPrint);
})();
