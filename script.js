// Organizational Chart Modal
document.addEventListener("DOMContentLoaded", function () {
  const modal = document.getElementById("orgChartModal");
  const openBtn = document.getElementById("orgChartBtn");
  const closeBtn = document.querySelector(".close-btn");

  const img = document.getElementById("orgChartImage");
  const zoomIn = document.getElementById("zoomInBtn");
  const zoomOut = document.getElementById("zoomOutBtn");
  const zoomReset = document.getElementById("zoomResetBtn");

  let scale = 1;
  let posX = 0;
  let posY = 0;
  let isDragging = false;
  let startX, startY;

  openBtn.onclick = () => {
    modal.style.display = "block";
    document.body.style.overflow = "hidden";
    resetTransform();
  };

  closeBtn.onclick = () => {
    modal.style.display = "none";
    document.body.style.overflow = "auto";
  };

  zoomIn.onclick = () => {
    scale += 0.2;
    if (scale > 3) scale = 3;
    updateTransform();
  };

  zoomOut.onclick = () => {
    scale -= 0.2;
    if (scale < 0.5) scale = 0.5;
    updateTransform();
  };

  zoomReset.onclick = () => {
    resetTransform();
  };

  function resetTransform() {
    scale = 1;
    posX = 0;
    posY = 0;
    updateTransform();
  }

  function updateTransform() {
    img.style.transform = `translate(${posX}px, ${posY}px) scale(${scale})`;
  }

  // Dragging
  img.addEventListener("mousedown", (e) => {
    if (scale <= 1) return; // Only enable dragging when zoomed in
    isDragging = true;
    startX = e.clientX - posX;
    startY = e.clientY - posY;
    img.style.cursor = "grabbing";
  });

  document.addEventListener("mouseup", () => {
    isDragging = false;
    img.style.cursor = scale > 1 ? "grab" : "default";
  });

  document.addEventListener("mousemove", (e) => {
    if (!isDragging) return;

    posX = e.clientX - startX;
    posY = e.clientY - startY;

    updateTransform();
  });

  // Close modal when clicking outside modal content
  modal.addEventListener("click", function (e) {
    if (e.target === modal) {
      modal.style.display = "none";
      document.body.style.overflow = "auto";
      resetTransform();
    }
  });

  // Close modal with Escape key
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && modal.style.display === "block") {
      modal.style.display = "none";
      document.body.style.overflow = "auto";
      resetTransform();
    }
  });

  // Mouse wheel zoom
  const imageContainer = document.getElementById("imageContainer");
  if (imageContainer) {
    imageContainer.addEventListener("wheel", function (e) {
      e.preventDefault();
      if (e.deltaY < 0) {
        scale += 0.1;
        if (scale > 3) scale = 3;
      } else {
        scale -= 0.1;
        if (scale < 0.5) scale = 0.5;
      }
      updateTransform();
    });
  }

  // Error handling for image loading
  if (img) {
    img.onerror = function () {
      console.error("Error loading organizational chart image");
      img.style.display = "none";
      const errorDiv = document.createElement("div");
      errorDiv.textContent =
        "Error loading organizational chart image. Please check if the file exists.";
      errorDiv.style.cssText =
        "color: red; text-align: center; padding: 20px; margin: 20px; border: 1px solid red; border-radius: 5px;";
      modal.querySelector(".modal-body").appendChild(errorDiv);
    };

    img.onload = function () {
      console.log("Organizational chart image loaded successfully");
    };
  }
});

// Hero Slider Functionality
let currentSlide = 0;
const slides = document.querySelectorAll(".slide");
const dots = document.querySelectorAll(".dot");
const leftArrow = document.querySelector(".arrow.left");
const rightArrow = document.querySelector(".arrow.right");

function showSlide(index) {
  slides.forEach((slide) => slide.classList.remove("active"));
  dots.forEach((dot) => dot.classList.remove("active"));
  slides[index].classList.add("active");
  dots[index].classList.add("active");
  currentSlide = index;
}

function nextSlide() {
  currentSlide = (currentSlide + 1) % slides.length;
  showSlide(currentSlide);
}

function prevSlide() {
  currentSlide = (currentSlide - 1 + slides.length) % slides.length;
  showSlide(currentSlide);
}

// Auto-rotate every 5 seconds
setInterval(nextSlide, 5000);

// Event listeners for arrows
leftArrow.addEventListener("click", prevSlide);
rightArrow.addEventListener("click", nextSlide);

// Event listeners for dots
dots.forEach((dot, index) => {
  dot.addEventListener("click", () => showSlide(index));
});

// Initialize first slide
showSlide(0);

// Smooth Scroll for Navigation Links
document.querySelectorAll('.nav-links a[href^="#"]').forEach((anchor) => {
  anchor.addEventListener("click", function (e) {
    e.preventDefault();
    const target = document.querySelector(this.getAttribute("href"));
    target.scrollIntoView({
      behavior: "smooth",
    });
  });
});

// Scroll-Triggered Animations for Sections
const sections = document.querySelectorAll("section");
const observer = new IntersectionObserver(
  (entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add("animate");
      }
    });
  },
  { threshold: 0.1 },
);

sections.forEach((section) => {
  observer.observe(section);
});

// Sticky Navigation - Only the navigation links
window.addEventListener("scroll", function () {
  const navLinksContainer = document.querySelector(".nav-links-container");
  if (window.scrollY > 100) {
    navLinksContainer.classList.add("sticky");
  } else {
    navLinksContainer.classList.remove("sticky");
  }
});

// Back to Top Button
const backToTopButton = document.createElement("button");
backToTopButton.className = "back-to-top";
backToTopButton.innerHTML = '<i class="fas fa-arrow-up"></i>';
backToTopButton.setAttribute("aria-label", "Back to top");
document.body.appendChild(backToTopButton);

// Show/hide back to top button based on scroll position
window.addEventListener("scroll", function () {
  if (window.scrollY > 300) {
    backToTopButton.classList.add("show");
  } else {
    backToTopButton.classList.remove("show");
  }
});

// Smooth scroll to top when button is clicked
backToTopButton.addEventListener("click", function () {
  window.scrollTo({
    top: 0,
    behavior: "smooth",
  });
});

// Keyboard accessibility
backToTopButton.addEventListener("keydown", function (e) {
  if (e.key === "Enter" || e.key === " ") {
    e.preventDefault();
    window.scrollTo({
      top: 0,
      behavior: "smooth",
    });
  }
});
