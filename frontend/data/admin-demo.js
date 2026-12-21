export const orderStatuses = {
  pending: { label: "Chờ xác nhận", tone: "amber" },
  confirmed: { label: "Đã xác nhận", tone: "blue" },
  shipping: { label: "Đang giao", tone: "purple" },
  completed: { label: "Hoàn tất", tone: "green" },
  cancelled: { label: "Đã hủy", tone: "grey" },
};

export const catalog = { products: 16, members: 6 };

export const orders = [
  { id: "MH-0029", customer: "Nguyễn Minh Anh", date: "2026-12-20", status: "pending", paid: false, item: "Gundam Aerial", quantity: 1, price: 890000 },
  { id: "MH-0028", customer: "Trần Gia Huy", date: "2026-12-20", status: "shipping", paid: true, item: "Wing Gundam Zero EW", quantity: 1, price: 1890000 },
  { id: "MH-0027", customer: "Lê Khánh Linh", date: "2026-12-19", status: "confirmed", paid: false, item: "One Piece Roronoa Zoro", quantity: 2, price: 790000 },
  { id: "MH-0026", customer: "Phạm Quốc Bảo", date: "2026-12-19", status: "completed", paid: true, item: "Naruto Uzumaki Sage Mode", quantity: 1, price: 950000 },
  { id: "MH-0025", customer: "Võ Thảo Nguyên", date: "2026-12-18", status: "cancelled", paid: false, item: "Gundam Exia", quantity: 1, price: 980000 },
  { id: "MH-0024", customer: "Đỗ Hoàng Nam", date: "2026-12-18", status: "completed", paid: true, item: "Gundam Barbatos Lupus Rex", quantity: 2, price: 1390000 },
  { id: "MH-0023", customer: "Trần Minh Phương", date: "2026-12-17", status: "pending", paid: false, item: "One Piece Monkey D. Luffy Gear 5", quantity: 1, price: 1490000 },
  { id: "MH-0022", customer: "Đặng An Nhiên", date: "2026-12-17", status: "completed", paid: true, item: "Gundam Deathscythe Hell EW", quantity: 2, price: 1590000 },
];

const currency = new Intl.NumberFormat("vi-VN", {
  style: "currency",
  currency: "VND",
});

const dateFormat = new Intl.DateTimeFormat("vi-VN", {
  day: "2-digit",
  month: "2-digit",
  year: "numeric",
  timeZone: "UTC",
});

export const formatPrice = (value) => currency.format(value);
export const formatDate = (value) => dateFormat.format(new Date(value));
export const getTotal = (order) => order.quantity * order.price;
