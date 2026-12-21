import { formatDate, formatPrice, getTotal, orders, orderStatuses } from "./admin-demo";

export const categories = [
  { name: "Gundam", slug: "gundam", status: "active" },
  { name: "One Piece", slug: "one-piece", status: "active" },
  { name: "Naruto", slug: "naruto", status: "active" },
  { name: "Demon Slayer", slug: "demon-slayer", status: "active" },
  { name: "Dragon Ball", slug: "dragon-ball", status: "active" },
].map((category, index) => ({ ...category, id: index + 1, parent_id: null }));

export const brands = [
  { name: "Bandai Spirits", slug: "bandai-spirits", status: "active" },
  { name: "Banpresto", slug: "banpresto", status: "active" },
  { name: "MegaHouse", slug: "megahouse", status: "active" },
  { name: "Good Smile Company", slug: "good-smile-company", status: "hidden" },
].map((brand, index) => ({ ...brand, id: index + 1 }));

export const products = [
  ["Gundam Aerial", 0, 0, 890000, 12],
  ["Wing Gundam Zero EW", 0, 0, 1890000, 8],
  ["Gundam Exia", 0, 0, 980000, 7],
  ["Gundam Barbatos Lupus Rex", 0, 0, 1390000, 4],
  ["Gundam Deathscythe Hell EW", 0, 0, 1590000, 3],
  ["One Piece Monkey D. Luffy Gear 5", 1, 1, 1490000, 20],
  ["One Piece Roronoa Zoro", 1, 1, 790000, 15],
  ["One Piece Nami", 1, 2, 1190000, 6],
  ["One Piece Trafalgar Law", 1, 2, 1420000, 5],
  ["Naruto Uzumaki Sage Mode", 2, 1, 950000, 12],
  ["Uchiha Sasuke", 2, 2, 1290000, 8],
  ["Hatake Kakashi", 2, 1, 820000, 9],
  ["Kamado Tanjiro", 3, 1, 920000, 5],
  ["Kamado Nezuko", 3, 3, 1180000, 0],
  ["Son Goku Super Saiyan", 4, 0, 1350000, 10],
  ["Vegeta Super Saiyan", 4, 1, 870000, 7],
].map(([name, category, brand, price, stock], index) => ({
  id: index + 1,
  sku: `MH-${String(index + 1).padStart(3, "0")}`,
  name,
  slug: name.toLowerCase().replace(/[^a-z0-9]+/g, "-").replace(/-$/, ""),
  category_id: categories[category].id,
  brand_id: brands[brand].id,
  price,
  quantity: stock,
  status: stock ? "active" : "hidden",
}));

const members = [
  ["Nguyễn Minh Anh", "minhanh@example.test"],
  ["Trần Gia Huy", "giahuy@example.test"],
  ["Lê Khánh Linh", "khanhlinh@example.test"],
  ["Phạm Quốc Bảo", "quocbao@example.test"],
  ["Võ Thảo Nguyên", "thaonguyen@example.test"],
  ["Đỗ Hoàng Nam", "hoangnam@example.test"],
].map(([name, email], index) => ({ id: index + 1, name, email, status: index === 5 ? "locked" : "active" }));

const visibility = {
  active: { label: "Đang hiển thị", tone: "green" },
  hidden: { label: "Đã ẩn", tone: "grey" },
};
const memberStatuses = {
  active: { label: "Hoạt động", tone: "green" },
  locked: { label: "Đã khóa", tone: "grey" },
};

const columns = (...labels) => labels.map((label) => ({
  label,
  numeric: ["Giá bán", "Tồn kho", "Số sản phẩm", "Tổng tiền"].includes(label),
}));

export const catalogSections = {
  products: "Sản phẩm",
  categories: "Danh mục",
  brands: "Thương hiệu",
};

export const adminTables = {
  products: {
    title: "Sản phẩm",
    description: "Danh sách mô hình trong cửa hàng.",
    searchLabel: "Tìm theo tên hoặc SKU",
    columns: columns("ID", "SKU", "Tên sản phẩm", "Danh mục", "Thương hiệu", "Giá bán", "Tồn kho", "Trạng thái"),
    statuses: visibility,
    rows: products.map((product) => ({
      id: product.id,
      status: product.status,
      cells: [
        product.id, product.sku, product.name,
        categories.find(({ id }) => id === product.category_id)?.name,
        brands.find(({ id }) => id === product.brand_id)?.name,
        formatPrice(product.price), product.quantity,
      ],
    })),
  },
  categories: {
    title: "Danh mục",
    searchLabel: "Tìm theo tên hoặc slug",
    columns: columns("ID", "Tên danh mục", "Slug", "Số sản phẩm", "Trạng thái"),
    statuses: visibility,
    rows: categories.map((category) => ({
      id: category.id,
      status: category.status,
      cells: [category.id, category.name, category.slug, products.filter((product) => product.category_id === category.id).length],
    })),
  },
  brands: {
    title: "Thương hiệu",
    searchLabel: "Tìm theo tên hoặc slug",
    columns: columns("ID", "Tên thương hiệu", "Slug", "Số sản phẩm", "Trạng thái"),
    statuses: visibility,
    rows: brands.map((brand) => ({
      id: brand.id,
      status: brand.status,
      cells: [brand.id, brand.name, brand.slug, products.filter((product) => product.brand_id === brand.id).length],
    })),
  },
  users: {
    title: "Thành viên",
    searchLabel: "Tìm theo tên hoặc email",
    columns: columns("Họ tên", "Email", "Trạng thái"),
    statuses: memberStatuses,
    rows: members.map((member) => ({
      id: member.id,
      status: member.status,
      cells: [member.name, member.email],
    })),
  },
  orders: {
    title: "Đơn hàng",
    description: "Chọn mã đơn để xem sản phẩm và thông tin thanh toán.",
    searchLabel: "Tìm theo mã đơn hoặc tên khách",
    columns: columns("Mã đơn", "Khách hàng", "Ngày đặt", "Tổng tiền", "Trạng thái"),
    statuses: orderStatuses,
    rows: orders.map((order) => ({
      id: order.id,
      href: `/admin/orders/${order.id}`,
      status: order.status,
      cells: [order.id, order.customer, formatDate(order.date), formatPrice(getTotal(order))],
    })),
  },
};
