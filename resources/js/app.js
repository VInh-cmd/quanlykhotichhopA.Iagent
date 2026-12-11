import flatpickr from "flatpickr";
import TomSelect from "tom-select";
import "./bootstrap";

// @ts-ignore
window.TomSelect = TomSelect;
window.flatpickr = flatpickr;

const navigation = document.getElementById("mobile-navigation");
const navigationTrigger = document.getElementById("open-navigation");
const desktopNavigation = document.getElementById("desktop-navigation");

if (navigation && navigationTrigger) {
    const desktop = window.matchMedia("(min-width: 1024px)");

    navigationTrigger.addEventListener("click", () => {
        navigation.showModal();
        navigationTrigger.setAttribute("aria-expanded", "true");
    });

    navigation.addEventListener("close", () => {
        navigationTrigger.setAttribute("aria-expanded", "false");
        if (desktop.matches) {
            const desktopLink = desktopNavigation?.querySelector("a[aria-current]")
                ?? desktopNavigation?.querySelector("nav a");
            desktopLink?.focus();
            return;
        }

        navigationTrigger.focus();
    });

    navigation.addEventListener("click", (event) => {
        if (event.target === navigation && event.clientX >= navigation.getBoundingClientRect().right) {
            navigation.close();
        }
    });

    desktop.addEventListener("change", (event) => {
        if (event.matches && navigation.open) {
            navigation.close();
        }
    });
}

// import Alpine from 'alpinejs';
// window.Alpine = Alpine;
// Alpine.start();
