# Make a Payment Wizard – Figma Component Spec

Use this spec to build the **Make a Payment** wizard as a Figma component. A live capture is in `docs/wptran-make-payment-wizard-capture.png` (import that image into Figma as reference or trace over it).

---

## Component name

**Make a Payment Wizard** (4-step flow)

---

## Structure

- **Container:** `wptran-make-payment-wizard`
  - **Stack:** Vertical list of step cards, no gap between cards.
  - **Step card** (repeat 4×): border, rounded corners, white background.

### Step card (each step)

1. **Header row** (always visible)
   - Step number circle (left)
   - Step title (middle)
   - Step summary text, right-aligned (e.g. "Payment Plus", "Test card ending in 4242") — optional
   - Chevron (right): down when collapsed, up when expanded
2. **Body** (visible when step is current/expanded)
   - Step 1: Dropdown "Select payment type" + Next button
   - Step 2: "Payment method" display + "Select or add" + Back / Next
   - Step 3: Date input + Back / Next
   - Step 4: Review summary (4 rows) + Back / Authorize Payment + message area (success/error)

---

## Design tokens (from CSS)

| Token / use            | Value           | Notes                    |
|------------------------|-----------------|--------------------------|
| **Primary (accent)**   | `#0073aa`       | Current step circle, Next, Authorize |
| **Primary hover**     | `#005a87`       |                          |
| **Complete step**     | `#2e7d32`       | Green circle             |
| **Secondary / Back**  | `#6c757d`       | Grey button              |
| **Border default**    | `#e0e0e0`       | Card border              |
| **Border light**      | `#eee`, `#ddd`  | Internal dividers, inputs |
| **Background muted**  | `#f8f9fa`       | Header hover             |
| **Review panel bg**   | `#f9f9f9`       | Step 4 summary box       |
| **Text primary**      | `#333`          |                          |
| **Text secondary**    | `#555`, `#666`  | Labels, summary          |
| **Locked step**       | `#777`          | Text when step locked    |
| **Error message bg**  | `#f8d7da`       |                          |
| **Error text**        | `#721c24`       |                          |
| **Error border**      | `#f5c6cb`       |                          |
| **Success message bg** | `#d4edda`     |                          |
| **Success text**      | `#155724`       |                          |
| **Success border**    | `#c3e6cb`       |                          |

### Typography

| Element           | Size  | Weight | Color   |
|-------------------|-------|--------|--------|
| Step header       | 16px  | —      | inherit |
| Step title        | 18px  | 600    | inherit |
| Step summary      | 15px  | —      | #555    |
| Step number circle| 16px  | 600    | #666 / #fff |
| Body labels       | 16px  | bold   | #333    |
| Review label      | 16px  | bold   | #555    |
| Review value      | 16px  | —      | #333    |
| Buttons           | 16px  | 500    | #fff    |
| Message (error/success) | 16px | —  | see tokens above |

### Spacing & layout

| Element              | Value        |
|----------------------|-------------|
| Card border radius   | 8px         |
| Card margin bottom   | 20px        |
| Header padding       | 16px 20px   |
| Header gap           | 16px        |
| Step number circle   | 36×36px     |
| Body padding         | 0 20px 20px |
| Body top border      | 1px solid #eee |
| Form group margin-top| 20px        |
| Label margin-bottom | 8px         |
| Button padding       | 12px 24px   |
| Button border radius | 4px         |
| Actions margin-top   | 24px        |
| Actions gap          | 15px        |
| Review summary padding | 20px      |
| Review row padding   | 10px 0      |
| Review summary radius| 6px         |
| Message margin-top   | 16px        |
| Message padding      | 12px 16px   |
| Input min-height     | 48px        |
| Input padding        | 12px 14px   |
| Input border radius  | 4px         |

### Step states

- **Locked:** opacity 0.75, header text #777, no hover change.
- **Current:** step number circle = primary blue (#0073aa), body visible.
- **Complete:** step number circle = green (#2e7d32), summary text shown in header.

---

## Variants to include in Figma

1. **Step 1 current** – Payment Type expanded, steps 2–4 locked.
2. **Step 2 current** – Payment Method expanded, 1 complete, 3–4 locked.
3. **Step 3 current** – Payment Date expanded, 1–2 complete, 4 locked.
4. **Step 4 current** – Review & Authorize expanded, 1–3 complete, summary filled, Back + Authorize Payment.
5. **Step 4 with error** – Same as 4 + red error message below buttons (e.g. "Must Supply Application Number.").
6. **Step 4 with success** – Same as 4 + green success message (optional).

---

## Copy (default labels)

- Step 1: **Payment Type** | "Select payment type" (dropdown label).
- Step 2: **Payment Method** | "Payment method" | "No method selected" / "Test card ending in 4242" | "Select or add".
- Step 3: **Payment Date** | "Payment date".
- Step 4: **Review & Authorize** | "Payment type:" | "Payment method:" | "Payment date:" | "Amount:" | **Back** | **Authorize Payment**.
- Error example: "Must Supply Application Number."

---

## Reference images

- **Element-only (recommended for Figma component):** `docs/wptran-make-payment-wizard-component.png` — capture of `div.wptran-make-payment-wizard` only (~980×715px). Use this as the main reference; place in Figma and create a component/frame from it.
- **Full viewport:** `docs/wptran-make-payment-wizard-capture.png` — includes surrounding layout.
- In Figma: Place the image on the canvas, then create a frame (e.g. 980×715) and build the component on top using this spec, or trace over the image.

---

## Optional: Code-to-canvas (Figma MCP)

To capture the live wizard from the app into Figma:

1. Open the Make a Payment page in the browser (e.g. `/portal/make-payment/`).
2. In Cursor, prompt: *"Capture the Make a Payment wizard UI in a new Figma file"* (or *"...to my clipboard"*).
3. If your Figma MCP has **Code to Canvas** (`generate_figma_design`), use the browser toolbar to **Select element** (wizard only) or **Entire screen**, then complete the capture.

If that tool isn’t available, use the reference image plus this spec to build the component in Figma.
