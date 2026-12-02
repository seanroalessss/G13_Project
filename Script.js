document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // LOGIN AND REGISTRATION FORM SWITCHING
    // =====================================

    const loginForm = document.getElementById("loginForm");
    const registerForm = document.getElementById("registerForm");

    function showForm(formName) {
        if (!loginForm || !registerForm) return;

        const isLogin = formName === "login";
        loginForm.classList.toggle("hidden", !isLogin);
        registerForm.classList.toggle("hidden", isLogin);

        const title = document.getElementById("formTitle");
        const subtitle = document.getElementById("formSubtitle");

        if (title) {
            title.textContent = isLogin
                ? "Sign in to your account"
                : "Create your account";
        }

        if (subtitle) {
            subtitle.textContent = isLogin
                ? "Enter your details to access your account."
                : "Register to access your barangay services.";
        }
    }

    document.querySelectorAll(".switch-button").forEach(button => {
        button.addEventListener("click", function () {
            showForm(this.dataset.form);
        });
    });


    // =====================================
    // FALLING CHERRY BLOSSOM EFFECT
    // =====================================

    const petalLayer = document.getElementById("petalLayer");
    const prefersReducedMotion =
        window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    if (petalLayer && !prefersReducedMotion) {
        petalLayer.innerHTML = "";

        for (let i = 0; i < 38; i++) {
            const petal = document.createElement("span");
            petal.className = "petal";
            petal.style.setProperty("--left", Math.random() * 100 + "%");
            petal.style.setProperty("--size", (8 + Math.random() * 12) + "px");
            petal.style.setProperty("--duration", (7 + Math.random() * 8) + "s");
            petal.style.setProperty("--delay", (-Math.random() * 15) + "s");
            petal.style.setProperty("--drift", (-45 + Math.random() * 90) + "px");
            petalLayer.appendChild(petal);
        }
    }


    // =====================================
    // DASHBOARD / INDIVIDUAL SERVICE NAVIGATION
    // =====================================

    const dashboardWelcome = document.querySelector(".dashboard-welcome");
    const serviceGrid = document.querySelector(".service-grid");
    const moduleGrid = document.querySelector(".module-grid");

    // Login/register page has no dashboard, so stop here safely.
    if (!moduleGrid) return;

    const modules = Array.from(
        moduleGrid.querySelectorAll(":scope > .module-card")
    );

    const serviceCards = document.querySelectorAll(
        ".service-grid .service-card[href^='#']"
    );

    function showDashboard(updateAddress) {
        if (dashboardWelcome) dashboardWelcome.hidden = false;
        if (serviceGrid) serviceGrid.hidden = false;

        moduleGrid.hidden = false;
        moduleGrid.classList.remove("service-view");

        modules.forEach(module => {
            module.hidden = true;
            module.classList.remove("module-highlight");
        });

        if (updateAddress) {
            history.pushState(
                null,
                "",
                window.location.pathname + window.location.search
            );
        }

        window.scrollTo({
            top: 0,
            behavior: prefersReducedMotion ? "auto" : "smooth"
        });
    }

    function openService(serviceId) {
        const selectedModule = document.getElementById(serviceId);

        // Only allow IDs belonging to the service modules in this page.
        if (!selectedModule || !modules.includes(selectedModule)) return false;

        if (dashboardWelcome) dashboardWelcome.hidden = true;
        if (serviceGrid) serviceGrid.hidden = true;

        modules.forEach(module => {
            module.hidden = module !== selectedModule;
            module.classList.remove("module-highlight");
        });

        moduleGrid.hidden = false;
        moduleGrid.classList.add("service-view");
        selectedModule.hidden = false;
        selectedModule.classList.add("module-highlight");

        // Add the back button once, without changing the PHP form contents.
        if (!selectedModule.querySelector(":scope > .back-dashboard")) {
            const backButton = document.createElement("button");
            backButton.type = "button";
            backButton.className = "back-dashboard";
            backButton.textContent = "← Back to Dashboard";
            backButton.addEventListener("click", function () {
                showDashboard(true);
            });
            selectedModule.insertBefore(backButton, selectedModule.firstChild);
        }

        window.scrollTo({
            top: 0,
            behavior: prefersReducedMotion ? "auto" : "smooth"
        });

        return true;
    }

    serviceCards.forEach(card => {
        card.addEventListener("click", function (event) {
            event.preventDefault();
            const serviceId = this.getAttribute("href").slice(1);

            if (openService(serviceId)) {
                history.pushState(null, "", "#" + serviceId);
            }
        });
    });

    window.addEventListener("popstate", function () {
        const serviceId = window.location.hash.slice(1);
        if (serviceId && openService(serviceId)) return;
        showDashboard(false);
    });

    // Initial state: open a valid service hash, otherwise show dashboard.
    const initialService = window.location.hash.slice(1);
    if (!initialService || !openService(initialService)) {
        showDashboard(false);
    }

});

document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // LOGIN AND REGISTRATION FORM SWITCHING
    // =====================================

    const loginForm = document.getElementById("loginForm");
    const registerForm = document.getElementById("registerForm");

    function showForm(formName) {
        if (!loginForm || !registerForm) return;

        const isLogin = formName === "login";
        loginForm.classList.toggle("hidden", !isLogin);
        registerForm.classList.toggle("hidden", isLogin);

        const title = document.getElementById("formTitle");
        const subtitle = document.getElementById("formSubtitle");

        if (title) {
            title.textContent = isLogin
                ? "Sign in to your account"
                : "Create your account";
        }

        if (subtitle) {
            subtitle.textContent = isLogin
                ? "Enter your details to access your account."
                : "Register to access your barangay services.";
        }
    }

    document.querySelectorAll(".switch-button").forEach(button => {
        button.addEventListener("click", function () {
            showForm(this.dataset.form);
        });
    });


    // =====================================
    // FALLING CHERRY BLOSSOM EFFECT
    // =====================================

    const petalLayer = document.getElementById("petalLayer");
    const prefersReducedMotion =
        window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    if (petalLayer && !prefersReducedMotion) {
        petalLayer.innerHTML = "";

        for (let i = 0; i < 38; i++) {
            const petal = document.createElement("span");
            petal.className = "petal";
            petal.style.setProperty("--left", Math.random() * 100 + "%");
            petal.style.setProperty("--size", (8 + Math.random() * 12) + "px");
            petal.style.setProperty("--duration", (7 + Math.random() * 8) + "s");
            petal.style.setProperty("--delay", (-Math.random() * 15) + "s");
            petal.style.setProperty("--drift", (-45 + Math.random() * 90) + "px");
            petalLayer.appendChild(petal);
        }
    }


    // =====================================
    // DASHBOARD / INDIVIDUAL SERVICE NAVIGATION
    // =====================================

    const dashboardWelcome = document.querySelector(".dashboard-welcome");
    const serviceGrid = document.querySelector(".service-grid");
    const moduleGrid = document.querySelector(".module-grid");

    // Login/register page has no dashboard, so stop here safely.
    if (!moduleGrid) return;

    const modules = Array.from(
        moduleGrid.querySelectorAll(":scope > .module-card")
    );

    const serviceCards = document.querySelectorAll(
        ".service-grid .service-card[href^='#']"
    );

    function showDashboard(updateAddress) {
        if (dashboardWelcome) dashboardWelcome.hidden = false;
        if (serviceGrid) serviceGrid.hidden = false;

        moduleGrid.hidden = false;
        moduleGrid.classList.remove("service-view");

        modules.forEach(module => {
            module.hidden = true;
            module.classList.remove("module-highlight");
        });

        if (updateAddress) {
            history.pushState(
                null,
                "",
                window.location.pathname + window.location.search
            );
        }

        window.scrollTo({
            top: 0,
            behavior: prefersReducedMotion ? "auto" : "smooth"
        });
    }

    function openService(serviceId) {
        const selectedModule = document.getElementById(serviceId);

        // Only allow IDs belonging to the service modules in this page.
        if (!selectedModule || !modules.includes(selectedModule)) return false;

        if (dashboardWelcome) dashboardWelcome.hidden = true;
        if (serviceGrid) serviceGrid.hidden = true;

        modules.forEach(module => {
            module.hidden = module !== selectedModule;
            module.classList.remove("module-highlight");
        });

        moduleGrid.hidden = false;
        moduleGrid.classList.add("service-view");
        selectedModule.hidden = false;
        selectedModule.classList.add("module-highlight");

        // Add the back button once, without changing the PHP form contents.
        if (!selectedModule.querySelector(":scope > .back-dashboard")) {
            const backButton = document.createElement("button");
            backButton.type = "button";
            backButton.className = "back-dashboard";
            backButton.textContent = "← Back to Dashboard";
            backButton.addEventListener("click", function () {
                showDashboard(true);
            });
            selectedModule.insertBefore(backButton, selectedModule.firstChild);
        }

        window.scrollTo({
            top: 0,
            behavior: prefersReducedMotion ? "auto" : "smooth"
        });

        return true;
    }

    serviceCards.forEach(card => {
        card.addEventListener("click", function (event) {
            event.preventDefault();
            const serviceId = this.getAttribute("href").slice(1);

            if (openService(serviceId)) {
                history.pushState(null, "", "#" + serviceId);
            }
        });
    });

    window.addEventListener("popstate", function () {
        const serviceId = window.location.hash.slice(1);
        if (serviceId && openService(serviceId)) return;
        showDashboard(false);
    });

    // Initial state: open a valid service hash, otherwise show dashboard.
    const initialService = window.location.hash.slice(1);
    if (!initialService || !openService(initialService)) {
        showDashboard(false);
    }

});

document.addEventListener("DOMContentLoaded", function () {

    // =====================================
    // LOGIN AND REGISTRATION FORM SWITCHING
    // =====================================

    const loginForm = document.getElementById("loginForm");
    const registerForm = document.getElementById("registerForm");

    function showForm(formName) {
        if (!loginForm || !registerForm) return;

        const isLogin = formName === "login";
        loginForm.classList.toggle("hidden", !isLogin);
        registerForm.classList.toggle("hidden", isLogin);

        const title = document.getElementById("formTitle");
        const subtitle = document.getElementById("formSubtitle");

        if (title) {
            title.textContent = isLogin
                ? "Sign in to your account"
                : "Create your account";
        }

        if (subtitle) {
            subtitle.textContent = isLogin
                ? "Enter your details to access your account."
                : "Register to access your barangay services.";
        }
    }

    document.querySelectorAll(".switch-button").forEach(button => {
        button.addEventListener("click", function () {
            showForm(this.dataset.form);
        });
    });


    // =====================================
    // FALLING CHERRY BLOSSOM EFFECT
    // =====================================

    const petalLayer = document.getElementById("petalLayer");
    const prefersReducedMotion =
        window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    if (petalLayer && !prefersReducedMotion) {
        petalLayer.innerHTML = "";

        for (let i = 0; i < 38; i++) {
            const petal = document.createElement("span");
            petal.className = "petal";
            petal.style.setProperty("--left", Math.random() * 100 + "%");
            petal.style.setProperty("--size", (8 + Math.random() * 12) + "px");
            petal.style.setProperty("--duration", (7 + Math.random() * 8) + "s");
            petal.style.setProperty("--delay", (-Math.random() * 15) + "s");
            petal.style.setProperty("--drift", (-45 + Math.random() * 90) + "px");
            petalLayer.appendChild(petal);
        }
    }


    // =====================================
    // DASHBOARD / INDIVIDUAL SERVICE NAVIGATION
    // =====================================

    const dashboardWelcome = document.querySelector(".dashboard-welcome");
    const serviceGrid = document.querySelector(".service-grid");
    const moduleGrid = document.querySelector(".module-grid");

    // Login/register page has no dashboard, so stop here safely.
    if (!moduleGrid) return;

    const modules = Array.from(
        moduleGrid.querySelectorAll(":scope > .module-card")
    );

    const serviceCards = document.querySelectorAll(
        ".service-grid .service-card[href^='#']"
    );

    function showDashboard(updateAddress) {
        if (dashboardWelcome) dashboardWelcome.hidden = false;
        if (serviceGrid) serviceGrid.hidden = false;

        moduleGrid.hidden = false;
        moduleGrid.classList.remove("service-view");

        modules.forEach(module => {
            module.hidden = true;
            module.classList.remove("module-highlight");
        });

        if (updateAddress) {
            history.pushState(
                null,
                "",
                window.location.pathname + window.location.search
            );
        }

        window.scrollTo({
            top: 0,
            behavior: prefersReducedMotion ? "auto" : "smooth"
        });
    }

    function openService(serviceId) {
        const selectedModule = document.getElementById(serviceId);

        // Only allow IDs belonging to the service modules in this page.
        if (!selectedModule || !modules.includes(selectedModule)) return false;

        if (dashboardWelcome) dashboardWelcome.hidden = true;
        if (serviceGrid) serviceGrid.hidden = true;

        modules.forEach(module => {
            module.hidden = module !== selectedModule;
            module.classList.remove("module-highlight");
        });

        moduleGrid.hidden = false;
        moduleGrid.classList.add("service-view");
        selectedModule.hidden = false;
        selectedModule.classList.add("module-highlight");

        // Add the back button once, without changing the PHP form contents.
        if (!selectedModule.querySelector(":scope > .back-dashboard")) {
            const backButton = document.createElement("button");
            backButton.type = "button";
            backButton.className = "back-dashboard";
            backButton.textContent = "← Back to Dashboard";
            backButton.addEventListener("click", function () {
                showDashboard(true);
            });
            selectedModule.insertBefore(backButton, selectedModule.firstChild);
        }

        window.scrollTo({
            top: 0,
            behavior: prefersReducedMotion ? "auto" : "smooth"
        });

        return true;
    }

    serviceCards.forEach(card => {
        card.addEventListener("click", function (event) {
            event.preventDefault();
            const serviceId = this.getAttribute("href").slice(1);

            if (openService(serviceId)) {
                history.pushState(null, "", "#" + serviceId);
            }
        });
    });

    window.addEventListener("popstate", function () {
        const serviceId = window.location.hash.slice(1);
        if (serviceId && openService(serviceId)) return;
        showDashboard(false);
    });

    // Initial state: open a valid service hash, otherwise show dashboard.
    const initialService = window.location.hash.slice(1);
    if (!initialService || !openService(initialService)) {
        showDashboard(false);
    }

});

