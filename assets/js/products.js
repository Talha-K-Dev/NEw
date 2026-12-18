/* Fig & Olive menu. Prices here are for display only.
   The server (api/config.php) holds the prices that are actually charged. Keep both in sync. */
window.FO = {
  deliveryFee: 0,      // USD. 0 shows "Included". Must match DELIVERY_FEE_CENTS in api/config.php
  leadDays: 2,         // earliest bookable date = today + leadDays
  towns: ["Waterbury", "Watertown", "Wolcott", "Middlebury", "Southbury"],
  products: [
    { id: "small",  name: "Small board",  tagline: "Perfect for an intimate gathering.", serves: "Serves 2 to 4", price: 75,  min: 1,  img: "assets/img/board-small.jpg",
      desc: "A beautiful assortment of 6 premium cheeses, cured meats and seasonal gourmet accompaniments." },
    { id: "medium", name: "Medium board", tagline: "Made for sharing with friends.", serves: "Serves 4 to 6", price: 150, min: 1, img: "assets/img/board-medium.jpg",
      desc: "A beautiful assortment of 6 premium cheeses, cured meats and seasonal gourmet accompaniments." },
    { id: "large",  name: "Large board",  tagline: "A centerpiece for celebrations.", serves: "Serves 8 to 10", price: 190, min: 1, img: "assets/img/board-large.jpg",
      desc: "A beautiful assortment of 6 premium cheeses, cured meats and seasonal gourmet accompaniments." },
    { id: "xl",     name: "Extra large board", tagline: "Our showpiece for bigger crowds.", serves: "Serves 12 to 16", price: 230, min: 1, img: "assets/img/board-xl.jpg",
      desc: "A beautiful assortment of 6 premium cheeses, cured meats and seasonal gourmet accompaniments." },
    { id: "cups",   name: "Charcuterie cups", tagline: "Individual bites for your guests.", serves: "Serves 1 per cup", price: 12, min: 10, unit: "cup", img: "assets/img/cups.jpg",
      desc: "A small, beautiful arrangement of premium cheeses, cured meats and seasonal accompaniments. Minimum 10 cups per order." },
    { id: "grazing", name: "Grazing table", tagline: "A grazing spread for larger gatherings.", serves: "Custom quote", quote: true, img: "assets/img/events.jpg",
      desc: "Tell us about your event and we’ll send a custom quote." },
    { id: "custom", name: "Holiday & custom order", tagline: "Holidays, gifts and special occasions.", serves: "Custom quote", quote: true, img: "assets/img/board-xl.jpg",
      desc: "Share your ideas and we’ll discuss the details." }
  ]
};
