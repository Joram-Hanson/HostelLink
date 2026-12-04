/* CAMPUS PHOTOGRAPH
   Loads the university campus photo from the image's data-src. If the file
   is missing, the "Campus photograph coming soon" placeholder is shown
   instead of a broken image. To add a photo, save it at the data-src path. */
(function () {
    const view = document.getElementById("campusView");
    const image = document.getElementById("campusImage");
    if (!view || !image || !image.dataset.src) return;

    image.addEventListener("load", () => view.classList.add("has-photo"));
    image.addEventListener("error", () => view.classList.remove("has-photo"));
    image.src = image.dataset.src;
})();
