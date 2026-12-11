// ============================================================
// APP.JS - all interactive behaviour for the store page
// Handles the hero slider, color/size picker, checkout popup,
// and client-side validation for the forms.
// ============================================================

// Read the product list that index.php printed as "dbProducts"
const wrapper = document.querySelector(".sliderWrapper");
const menuItems = document.querySelectorAll(".menuItem");
const products = typeof dbProducts !== "undefined" ? dbProducts : [];

// The product currently shown in the featured section (starts with the first one)
let choosenProduct = products[0];

// Page elements that get updated when a different product is chosen
const currentProductImg = document.querySelector(".productImg");
const currentProductTitle = document.querySelector(".productTitle");
const currentProductPrice = document.querySelector(".productPrice");
const currentProductDescription = document.querySelector(".productDescription");
const currentProductColors = document.querySelectorAll(".color");
const currentProductSizes = document.querySelectorAll(".size");

// Hidden checkout inputs that store the chosen product, color, and size
const checkoutProductId = document.getElementById("checkoutProductId");
const checkoutColor = document.getElementById("checkoutColor");
const checkoutSize = document.getElementById("checkoutSize");

// Fill the featured product area with one product's data
function updateProductDetails(product) {
  if (!product) return;

  currentProductTitle.textContent = product.title;
  currentProductPrice.textContent = `${product.price}$`;
  currentProductDescription.textContent = product.description;
  currentProductImg.src = product.colors[0].img;
  currentProductImg.alt = product.title;

  if (checkoutProductId) checkoutProductId.value = product.id;
  if (checkoutColor) checkoutColor.value = product.colors[0].code;

  currentProductColors.forEach((colorElement, index) => {
    const productColor = product.colors[index];
    colorElement.style.backgroundColor = productColor.code;
    colorElement.style.border = productColor.code === "white" ? "1px solid gray" : "none";
    colorElement.style.boxSizing = "border-box";
    colorElement.onclick = () => {
      currentProductImg.src = productColor.img;
      if (checkoutColor) checkoutColor.value = productColor.code;
    };
  });
}

// Show the first product as soon as the page loads
updateProductDetails(choosenProduct);

// Clicking a product name in the nav moves the slider and updates the details
menuItems.forEach((item, index) => {
  item.addEventListener("click", () => {
    wrapper.style.transform = `translateX(${-100 * index}%)`;
    choosenProduct = products[index];
    updateProductDetails(choosenProduct);
  });
});

// Size buttons: highlight the selected size and save it in the hidden checkout input
currentProductSizes.forEach((size) => {
  size.addEventListener("click", () => {
    currentProductSizes.forEach((s) => {
      s.style.backgroundColor = "white";
      s.style.color = "black";
    });
    size.style.backgroundColor = "black";
    size.style.color = "white";
    if (checkoutSize) checkoutSize.value = size.textContent.trim();
  });
});

// ============================================================
// CHECKOUT POPUP
// BUY NOW opens the payment form; the X button closes it again.
// ============================================================
const productButton = document.querySelector(".productButton");
const payment = document.querySelector(".payment");
const close = document.querySelector(".close");

// Open the checkout form
productButton.addEventListener("click", () => {
  payment.style.display = "flex";
});

// Close the checkout form
close.addEventListener("click", () => {
  payment.style.display = "none";
});

// ============================================================
// FORM VALIDATION HELPERS
// These show small red error messages under each input.
// ============================================================

// Simple email format check (something@something.something)
function validateEmail(value) {
  const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  return emailPattern.test(value.trim());
}

// Put an error message under one field (or clear it when message is empty)
function setFieldError(fieldId, message) {
  const field = document.getElementById(fieldId);
  const error = document.querySelector(`[data-for="${fieldId}"]`);

  if (field) {
    field.setAttribute("aria-invalid", message ? "true" : "false");
    field.style.borderColor = message ? "#d93025" : "";
    field.style.boxShadow = message ? "0 0 0 1px rgba(217,48,37,0.15)" : "";
  }

  if (error) {
    error.textContent = message || "";
  }
}

// ============================================================
// SIGN IN FORM VALIDATION
// ============================================================
const signinForm = document.getElementById("signinForm");
if (signinForm) {
  signinForm.addEventListener("submit", (event) => {
    const emailValue = document.getElementById("signinEmail").value;
    const passwordValue = document.getElementById("signinPassword").value;
    let valid = true;

    if (!emailValue.trim()) {
      setFieldError("signinEmail", "Email is required.");
      valid = false;
    } else if (!validateEmail(emailValue)) {
      setFieldError("signinEmail", "Please enter a valid email address.");
      valid = false;
    } else {
      setFieldError("signinEmail", "");
    }

    if (!passwordValue.trim()) {
      setFieldError("signinPassword", "Password is required.");
      valid = false;
    } else if (passwordValue.length < 6) {
      setFieldError("signinPassword", "Password must be at least 6 characters long.");
      valid = false;
    } else {
      setFieldError("signinPassword", "");
    }

    if (!valid) event.preventDefault();
  });
}

// ============================================================
// SIGN UP FORM VALIDATION
// ============================================================
const signupForm = document.getElementById("signupForm");
if (signupForm) {
  signupForm.addEventListener("submit", (event) => {
    const nameValue = document.getElementById("signupName").value.trim();
    const emailValue = document.getElementById("signupEmail").value.trim();
    const passwordValue = document.getElementById("signupPassword").value;
    const confirmPasswordValue = document.getElementById("signupConfirmPassword").value;
    let valid = true;

    if (!nameValue) {
      setFieldError("signupName", "Full name is required.");
      valid = false;
    } else {
      setFieldError("signupName", "");
    }

    if (!emailValue) {
      setFieldError("signupEmail", "Email is required.");
      valid = false;
    } else if (!validateEmail(emailValue)) {
      setFieldError("signupEmail", "Please enter a valid email address.");
      valid = false;
    } else {
      setFieldError("signupEmail", "");
    }

    if (!passwordValue) {
      setFieldError("signupPassword", "Password is required.");
      valid = false;
    } else if (passwordValue.length < 6) {
      setFieldError("signupPassword", "Password must be at least 6 characters long.");
      valid = false;
    } else {
      setFieldError("signupPassword", "");
    }

    if (!confirmPasswordValue) {
      setFieldError("signupConfirmPassword", "Please confirm your password.");
      valid = false;
    } else if (confirmPasswordValue !== passwordValue) {
      setFieldError("signupConfirmPassword", "Passwords do not match.");
      valid = false;
    } else {
      setFieldError("signupConfirmPassword", "");
    }

    if (!valid) event.preventDefault();
  });
}

// ============================================================
// INQUIRY FORM VALIDATION
// ============================================================
const inquiryForm = document.getElementById("inquiryForm");
if (inquiryForm) {
  inquiryForm.addEventListener("submit", (event) => {
    const nameValue = document.getElementById("inquiryName").value.trim();
    const emailValue = document.getElementById("inquiryEmail").value.trim();
    const subjectValue = document.getElementById("inquirySubject").value.trim();
    const messageValue = document.getElementById("inquiryMessage").value.trim();
    let valid = true;

    if (!nameValue) {
      setFieldError("inquiryName", "Name is required.");
      valid = false;
    } else {
      setFieldError("inquiryName", "");
    }

    if (!emailValue) {
      setFieldError("inquiryEmail", "Email is required.");
      valid = false;
    } else if (!validateEmail(emailValue)) {
      setFieldError("inquiryEmail", "Please enter a valid email address.");
      valid = false;
    } else {
      setFieldError("inquiryEmail", "");
    }

    if (!subjectValue) {
      setFieldError("inquirySubject", "Subject is required.");
      valid = false;
    } else {
      setFieldError("inquirySubject", "");
    }

    if (!messageValue) {
      setFieldError("inquiryMessage", "Message is required.");
      valid = false;
    } else {
      setFieldError("inquiryMessage", "");
    }

    if (!valid) event.preventDefault();
  });
}