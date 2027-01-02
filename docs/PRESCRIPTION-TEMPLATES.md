# Prescription template studio

Five editable starting designs follow the structure of the supplied stationery: Classic green, Dental blue/green, Clinical blue, Clinic navy and Amber letterhead. Real doctors' identities, credentials, numbers and logos from the references are not copied.

## How to use

Open Print settings -> Prescription template studio, or Prescriptions -> Prescription template studio as a manager. Choose a preset, enter the actual authorized identity in English/Dari, select separate heading/body fonts, colours, A4/A5 paper and sidebar position/width. Upload your own logo and optionally use a faint text/logo watermark. The live preview uses fictional placeholders. Save with the manager password and identity confirmation. Duplicate for another design; archive obsolete templates. Version checks prevent another browser tab from silently overwriting changes.

For blank stationery, choose Print blank pad from an active saved template. The blank pad is not a valid prescription until completed and signed by an authorized practitioner. No signature or treatment is generated.

For a dispensing copy, attach the original prescription reference at checkout, open its record in Prescriptions, select an active template, copy original directions exactly, optionally transcribe clinical fields, then verify. Verification saves an immutable design snapshot. Later template edits/archiving do not change that copy. Old verified records without a snapshot retain their prior layout.

## Fonts

Run `php artisan rx:fonts` once in the project directory. It downloads the upstream Vazirmatn v33.003 font and SIL OFL license onto the user's server, verifies the binary against its upstream Git blob hash and serves it locally. The source is https://github.com/rastikerdar/vazirmatn. No patient print page contacts a font CDN; subsequent printing works offline.

Titr/B Titr, B Nazanin, B Mitra, Amiri, Noto Naskh Arabic, Tahoma, Arial and Times New Roman use the fonts installed on the printing computer. Another installed font accepts its exact family name. Install licensed copies on each printing PC. Missing selected fonts trigger a visible fallback warning; the software does not claim that a fallback is Titr or that every font is bundled. No proprietary font files are supplied.

## Print settings

Select matching A4 (210x297 mm) or A5 (148x210 mm), portrait and 100% scale. Disable browser headers/footers and enable background graphics for coloured bands/watermarks. Test one sheet before a batch. Driver margins can differ; use 10-12 mm margins where necessary. Save as PDF is available through the same print dialog.

Long instructions continue onto numbered pages using measured available space. The renderer verifies exact text conservation before enabling Print. A layout error disables the button instead of silently cropping directions. Shorten header/footer text, reduce font sizes or choose A4 if the sidebar/header does not fit. Use the ready Print button rather than native printing before layout preparation.

## Privacy and boundaries

Only manually transcribed observations, diagnosis and instructions are accepted. No automatic diagnosis, dosing or treatment is produced. Patient-specific fields are encrypted, not saved in templates, not flashed into sessions after validation errors and not placed in notifications or access-audit details. Preserve APP_KEY and verified database backups. Manager template permissions, prescription authorization and print permissions remain enforced server-side.

Logo uploads are limited to PNG/JPEG/WebP, 256 KB and 1400 px. PHP GD re-encodes pixels and discards metadata. SVG, remote image URLs and arbitrary HTML/CSS are not supported. Use authorized artwork and actual registration information only. Documents remain dispensing copies, not new medical orders or audited/legal certifications.

## Upgrade and tests

Back up database and .env, update main and run pending migrations through the existing launcher. An additive migration creates prescription_templates and adds nullable snapshot/encrypted-clinical fields; old clinical content is not rewritten. Run rx:fonts once; enable PHP GD for logo uploads.

The new tests cover defaults, revisions, authorization, validation, image sanitization, encryption and immutable reprints. Browser tests generate actual A4/A5 PDFs, check long-text pagination, local-font loading, missing-font warnings, live preview and mobile widths. Existing ERP/access and POS/notification tests remain enabled.
