// SPACEo JavaScript

// Search form validation
const searchForm = document.querySelector(".search-box");

if (searchForm) {
  searchForm.addEventListener("submit", function (event) {
    const searchInput = document.querySelector("#search");
    const categoryInput = document.querySelector("#category");

    const searchValue = searchInput.value.trim();
    const categoryValue = categoryInput.value;

    if (searchValue === "" && categoryValue === "") {
      event.preventDefault();
      alert("Please enter a search or select a category.");
    }
  });
}
