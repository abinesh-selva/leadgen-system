# Orange Digital Developer Task

## Project Overview
This project is a high-performance, responsive landing page and admin dashboard for **Orange Digital**, a growth marketing agency. The goal was to build a visually stunning, conversion-focused website using **PHP**, **Tailwind CSS**, and **Vanilla JavaScript**, ensuring code modularity and maintainability.

## 📂 Project Structure
To align with professional standards, the project file structure was reorganized to separate public assets, configuration, and backend logic.

*   **`public/`**: The web root. All directly accessible files live here.
    *   `index.php`: The main landing page.
    *   `admin/`: The protected admin dashboard.
    *   `api/`: Backend endpoints (e.g., `contact.php`).
    *   `css/` & `js/`: Separated static assets.
*   **`config/`**: Contains sensitive configuration files (e.g., `database.php`), kept outside the mess of public files where possible (conceptually).
*   **`sql/`**: Database schema definitions.

## 🚀 Key Features & Implementation Logic

### 1. Infinite Looping Text Animation
**Goal:** Create a smooth, vertical sliding text effect ("Data-Driven", "ROI-Focused", etc.) in the Hero section that loops infinitely without visible jumps.

**Approach:**
We used a **CSS Keyframe Animation** combined with a duplicated first item at the end of the list.
*   **Structure:** A flex container moving vertically inside a fixed-height parent with `overflow: hidden`.
*   **The Trick:** The list contains 5 items: `[Item 1, Item 2, Item 3, Item 4, Item 1 (Clone)]`.
*   **Animation Logic:** The animation moves the list from `0%` to `-80%` (the position of the cloned final item). Since the cloned item at `-80%` is visually identical to `Item 1` at `0%`, the animation instantly snaps back to `0%` at the end of the cycle, creating a seamless "infinite" loop.

```javascript
/* tailwind.config.js */
keyframes: {
    textSlide: {
        '0%, 20%': { transform: 'translateY(0%)' },   // Show Item 1
        '25%, 45%': { transform: 'translateY(-20%)' }, // Show Item 2
        // ... intermediate steps ...
        '100%': { transform: 'translateY(-80%)' },     // Show Item 1 Clone
    }
}
```

### 2. Smart FAQ Accordion
**Goal:** A smooth accordion where opening one item automatically closes others, and the first item is open by default.

**Approach:**
Instead of native `<details>` elements (which can be hard to animate smoothly), we used standard `div`s with CSS Grid transitions.
*   **Transition:** The content container toggles between `grid-template-rows: 0fr` (collapsed) and `1fr` (expanded).
*   **Logic (`main.js`):**
    1.  When clicked, the function checks if the item is already active.
    2.  It iterates through *all* items and removes the `.active` class to close them.
    3.  It adds the `.active` class to the clicked item (if it wasn't already open).
    4.  A `DOMContentLoaded` listener automatically clicks the first item on page load.

### 3. AJAX Contact Form with Feedback
**Goal:** Submit the contact form without refreshing the page and provide instant feedback via a modal.

**Approach:**
We intercepted the default form submission using JavaScript.
*   **Validation:** Basic client-side checks (empty fields, phone length).
*   **Submission:** Used `fetch()` to send JSON data to `api/contact.php`.
*   **Feedback:** Created a reusable `showModal(title, message, success)` function that dynamically updates the DOM to show success or error states, keeping the UI clean and responsive.

```javascript
/* main.js snippet */
consultForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    // ... gather data ...
    const response = await fetch('api/contact.php', { ... });
    // ... handle result ...
    showModal("Success!", "We'll be in touch.", true);
});
```

### 4. Responsive Design Enhancements
**Goal:** Ensure the site looks perfect on all devices, specifically fixing tablet "crowding".

**Approach:**
*   **Navigation:** Switched the mobile menu breakpoint from `md` (tablet) to `lg` (laptop) to give tablets more breathing room.
*   **Grid Layouts:** Updated pricing and testimonial grids to use `grid-cols-1` on mobile, `grid-cols-2` on tablet, and `grid-cols-4` on desktop.

## 🛠️ Setup Instructions

1.  **Database:** Import `sql/schema.sql` into your MySQL database.
2.  **Configuration:** Update `config/database.php` with your database credentials.
3.  **Run Locally:**
    Since the public files are in `public/`, run the built-in PHP server targeting that directory:
    ```bash
    php -S localhost:8000 -t public
    ```
4.  **Access:**
    *   Website: `http://localhost:8000`
    *   Admin: `http://localhost:8000/admin`
  
Site URL:

Home page: https://leadgen-landingpage.gt.tc/public/
Admin page: https://leadgen-landingpage.gt.tc/public/admin/

Admin login:
Username: admin
Password: Orange@2024
