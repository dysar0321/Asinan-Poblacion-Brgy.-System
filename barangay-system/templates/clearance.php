<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<style>
* { margin: 0; padding: 0; box-sizing: border-box; }

body {
    font-family: Tahoma, Arial, sans-serif;
    background: #fff;
    color: #000;
}

/* Letter 8.5 × 11 in */
.page {
    position: relative;
    width: 8.5in;
    min-height: 11in;
    margin: 0 auto;
    padding: 0.4in 0.6in 0.4in 0.6in;
    background: #fff;
}

/* ── Header table ─── */
.header-table {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 2px;
}
.header-table td { vertical-align: middle; padding: 0; }
.header-logo-left  { width: 1.1in; text-align: left; }
.header-logo-right { width: 1.4in; text-align: right; }
.header-logo-left img  { width: 1.0in; height: 1.0in; object-fit: contain; }
.header-logo-right img { width: 1.3in; height: 1.2in; object-fit: contain; }

.header-center {
    text-align: center;
    line-height: 1.3;
}
.header-center .line1 { font-size: 13pt; font-weight: bold; }
.header-center .line2 { font-size: 13pt; font-weight: bold; }
.header-center .line3 { font-size: 13pt; font-weight: bold; }
.header-center .line4 { font-size: 14pt; font-weight: bold; }
.header-center .line5 { font-size: 12pt; font-weight: normal; }

/* ── Title ─── */
.cert-title {
    text-align: center;
    font-size: 36pt;
    font-weight: bold;
    margin: 12px 0 10px 0;
    font-family: Tahoma, Arial, sans-serif;
}

/* ── Year in top-right ─── */
.cert-year {
    position: absolute;
    top: 0.38in;
    right: 0.6in;
    font-size: 12pt;
    font-weight: bold;
}

/* ── Body ─── */
.body-text { font-size: 12pt; line-height: 1.6; }
.salutation { font-weight: bold; margin-bottom: 8px; margin-top: 4px; }
.para {
    text-align: justify;
    text-indent: 0.5in;
    margin-bottom: 8px;
    font-size: 12pt;
}

/* ── Applicant info block ─── */
.applicant-block {
    margin-top: 20px;
    display: flex;
    gap: 0.4in;
    align-items: flex-start;
}
.applicant-left { flex: 1; }
.applicant-right { width: 3.0in; }

.app-sig-line { border-top: 1px solid #000; margin-bottom: 2px; }
.app-name  { font-size: 13pt; font-weight: bold; text-align: center; }
.app-label { font-size: 12pt; text-align: center; margin-bottom: 10px; }
.cta-field { font-size: 12pt; font-weight: bold; margin-bottom: 2px; }

/* ── Footer row: issued date | validity | signature ─── */
.footer-row {
    margin-top: 18px;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.2in;
}
.footer-issued   { flex: 1; font-size: 12pt; font-weight: bold; line-height: 1.6; }
.footer-validity { flex: 1; font-size: 9pt; font-weight: bold; text-align: center; border: 1px solid #000; padding: 6px 8px; line-height: 1.4; align-self: flex-end; }
.footer-sig { width: 2.8in; text-align: center; }
.sig-img { display: block; margin: 0 auto 2px; max-height: 0.55in; max-width: 2.2in; object-fit: contain; }
.sig-name  { font-size: 12pt; font-weight: bold; border-top: 1px solid #000; padding-top: 3px; }
.sig-title { font-size: 12pt; }

@media print {
    body { background: #fff !important; }
    .page { width: 8.5in !important; min-height: 11in !important; padding: 0.4in 0.6in !important; box-shadow: none !important; }
}
@page { size: letter portrait; margin: 0; }
</style>
</head>
<body>
<div class="page">

  <div class="cert-year">{{CERT_YEAR}}</div>

  <!-- Header -->
  <table class="header-table">
    <tr>
      <td class="header-logo-left">{{BARANGAY_LOGO}}</td>
      <td class="header-center">
        <div class="line1">Republic of the Philippines</div>
        <div class="line2">Province of Zambales</div>
        <div class="line3">Municipality of Subic</div>
        <div class="line4">BARANGAY ASINAN POBLACION</div>
        <div class="line5">OFFICE OF THE PUNONG BARANGAY</div>
      </td>
      <td class="header-logo-right">{{BAGONG_PILIPINAS_LOGO}}</td>
    </tr>
  </table>

  <!-- Title -->
  <div class="cert-title">BARANGAY CLEARANCE</div>

  <!-- Body -->
  <div class="body-text">
    <p class="salutation">TO WHOM IT MAY CONCERN,</p>

    <p class="para">
      This is to certify that <strong>{{FULL_NAME}}</strong>, of legal age,
      {{CIVIL_STATUS}}, a bonafide resident of <strong>{{ADDRESS}}</strong> since birth
      whose signature appears below is personally known to me to be a person of good
      moral character, peaceful and law-abiding citizen of this Barangay; and no pending
      criminal and or derogatory records filed against his/her as of this date.
    </p>

    <p class="para">
      Issued this {{DATE_DAY}}{{DATE_SUFFIX}} day of {{DATE_MONTH}}, {{DATE_YEAR}} at
      Barangay Asinan Poblacion, Subic Zambales, for any legal purposes only.
    </p>
  </div>

  <!-- Applicant signature + CTA block -->
  <div class="applicant-block">
    <div class="applicant-left">
      <div style="margin-top:30px;">
        <div class="app-sig-line"></div>
        <div class="app-name">{{FULL_NAME}}</div>
        <div class="app-label">Applicant Signature</div>
        <div class="cta-field">Com. Tax Cert No. {{CTA_NUMBER}}</div>
        <div class="cta-field">Issued at: {{CTA_ISSUED_AT}}</div>
        <div class="cta-field">Date Issued: {{CTA_DATE_ISSUED}}</div>
      </div>
    </div>
    <div class="applicant-right">
      <!-- Thumb print area placeholder -->
      <table style="width:100%;border-collapse:collapse;margin-top:10px;">
        <tr>
          <td style="border:1px solid #000;width:50%;height:0.9in;text-align:center;font-size:9pt;vertical-align:middle;">LEFT</td>
          <td style="border:1px solid #000;width:50%;height:0.9in;text-align:center;font-size:9pt;vertical-align:middle;">RIGHT</td>
        </tr>
        <tr>
          <td colspan="2" style="text-align:center;font-size:9pt;padding-top:3px;">Thumb Marks</td>
        </tr>
      </table>
    </div>
  </div>

  <!-- Footer: validity notice + signature -->
  <div class="footer-row">
    <div class="footer-validity">
      This clearance is valid only for (3) three months from date of issuance.
    </div>
    <div class="footer-sig">
      {{CHAIRMAN_SIGNATURE}}
      <div class="sig-name">{{CAPTAIN_NAME}}</div>
      <div class="sig-title">Punong Barangay</div>
    </div>
  </div>

</div>
</body>
</html>
