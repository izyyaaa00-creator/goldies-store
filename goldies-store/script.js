const API_URL = "api.php";
const fallbackProducts = [
  {id:1,nama_produk:"Brownies Original",deskripsi:"Brownies klasik dengan rasa cokelat rich dan tekstur fudgy.",harga:35000,stok:20,kategori:"Chocolate",foto:"original.jpg"},
  {id:2,nama_produk:"Brownies Choco Chips",deskripsi:"Brownies cokelat dengan taburan chocolate chips.",harga:40000,stok:20,kategori:"Chocolate",foto:"choco-chips.jpg"},
  {id:3,nama_produk:"Brownies Matcha",deskripsi:"Perpaduan matcha dengan sentuhan white chocolate.",harga:42000,stok:20,kategori:"Matcha",foto:"matcha.jpg"},
  {id:4,nama_produk:"Brownies Biscoff Lotus",deskripsi:"Brownies dengan topping Lotus dan rasa karamel yang khas.",harga:45000,stok:20,kategori:"Special",foto:"biscoff-lotus.jpg"},
  {id:5,nama_produk:"Brownies Oreo",deskripsi:"Brownies lembut dengan cookies and cream yang renyah.",harga:40000,stok:20,kategori:"Special",foto:"oreo.jpg"},
  {id:6,nama_produk:"Brownies Strawberry",deskripsi:"Brownies cokelat dengan topping strawberry yang fruity.",harga:42000,stok:20,kategori:"Special",foto:"strawberry.jpg"}
];
const photoById = {1:"original.jpg",2:"choco-chips.jpg",3:"matcha.jpg",4:"biscoff-lotus.jpg",5:"oreo.jpg",6:"strawberry.jpg"};
let products = [], cart = [], activeCategory = "all";
const $ = id => document.getElementById(id);
const money = value => new Intl.NumberFormat("id-ID",{style:"currency",currency:"IDR",maximumFractionDigits:0}).format(Number(value)||0);
const safe = value => String(value ?? "").replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
function toast(message){$("toast").textContent=message;$("toast").classList.add("show");setTimeout(()=>$("toast").classList.remove("show"),2400);}
function photoFor(product){return photoById[Number(product.id)] || "original.jpg";}
async function loadProducts(){
  const grid=$("productGrid");
  try{
    const response=await fetch(`${API_URL}?aksi=produk`);
    if(!response.ok) throw new Error("Server API tidak merespons.");
    const result=await response.json();
    if(result.status!==true || !Array.isArray(result.data)) throw new Error(result.pesan || "Format data produk tidak sesuai.");
    products=result.data;
    $("apiMessage").textContent="Produk ditampilkan langsung dari database GOLDIES.";
  }catch(error){
    products=fallbackProducts;
    $("apiMessage").textContent="Mode tampilan demo: data API belum berhasil dimuat. Periksa Apache, MySQL, dan api.php sebelum melakukan pemesanan.";
  }
  renderProducts();
}
function renderProducts(){
  let list=[...products];
  if(activeCategory!=="all") list=list.filter(p=>String(p.kategori||"").toLowerCase()===activeCategory.toLowerCase());
  const sort=$("sortSelect").value;
  if(sort==="asc") list.sort((a,b)=>Number(a.harga)-Number(b.harga));
  if(sort==="desc") list.sort((a,b)=>Number(b.harga)-Number(a.harga));
  $("productGrid").innerHTML=list.length?list.map(p=>{
    const stock=Number(p.stok)||0;
    return `<article class="product-card">
      <img class="product-image" src="assets/${photoFor(p)}" alt="${safe(p.nama_produk)}" loading="lazy">
      <div class="product-info"><span class="product-category">${safe(p.kategori||"GOLDIES")}</span>
      <h3>${safe(p.nama_produk)}</h3><p class="product-desc">${safe(p.deskripsi||"Brownies premium GOLDIES.")}</p>
      <div class="product-bottom"><span class="price">${money(p.harga)}</span><button class="add-button" data-add="${Number(p.id)}" aria-label="Tambah ${safe(p.nama_produk)}" ${stock<1?"disabled":""}>+</button></div>
      <div class="stock-note">${stock>0?`Stok tersedia: ${stock}`:"Stok habis"}</div></div></article>`;
  }).join(""):`<div class="empty-state">Belum ada produk pada kategori ini.</div>`;
  document.querySelectorAll("[data-add]").forEach(btn=>btn.addEventListener("click",()=>addToCart(Number(btn.dataset.add))));
}
function addToCart(id){
  const p=products.find(x=>Number(x.id)===id); if(!p)return;
  const found=cart.find(x=>x.id===id);
  if(found){if(found.qty>=Number(p.stok)){toast("Jumlah melebihi stok yang tersedia.");return;}found.qty++;}
  else cart.push({id,qty:1});
  renderCart();toast(`${p.nama_produk} ditambahkan ke keranjang.`);
}
function changeQty(id,delta){
  const line=cart.find(x=>x.id===id),p=products.find(x=>Number(x.id)===id);if(!line||!p)return;
  line.qty+=delta;if(line.qty<1)cart=cart.filter(x=>x.id!==id);
  else if(line.qty>Number(p.stok)){line.qty=Number(p.stok);toast("Jumlah sudah mencapai stok tersedia.");}
  renderCart();
}
function cartDetails(){return cart.map(line=>({line,p:products.find(p=>Number(p.id)===line.id)})).filter(x=>x.p);}
function totalPrice(){return cartDetails().reduce((sum,x)=>sum+Number(x.p.harga)*x.line.qty,0);}
function renderCart(){
  $("cartCount").textContent=cart.reduce((s,x)=>s+x.qty,0);
  const details=cartDetails();
  $("cartItems").innerHTML=details.length?details.map(({line,p})=>`<div class="cart-row"><div><strong>${safe(p.nama_produk)}</strong><small>${money(p.harga)} × ${line.qty}</small></div><div class="qty-control"><button data-qty="${p.id}" data-delta="-1">−</button><span>${line.qty}</span><button data-qty="${p.id}" data-delta="1">+</button></div></div>`).join(""):`<p class="empty-cart">Keranjang kamu masih kosong.</p>`;
  document.querySelectorAll("[data-qty]").forEach(b=>b.addEventListener("click",()=>changeQty(Number(b.dataset.qty),Number(b.dataset.delta))));
  $("cartTotal").textContent=money(totalPrice());
  $("checkoutSummary").textContent=details.map(({line,p})=>`${p.nama_produk} (${line.qty}x)`).join(" • ")+` — Total ${money(totalPrice())}`;
}
function openCart(){$("cartDrawer").classList.add("open");$("drawerBackdrop").classList.add("show");$("cartDrawer").setAttribute("aria-hidden","false");}
function closeCart(){$("cartDrawer").classList.remove("open");$("drawerBackdrop").classList.remove("show");$("cartDrawer").setAttribute("aria-hidden","true");}
$("openCart").addEventListener("click",openCart);$("closeCart").addEventListener("click",closeCart);$("drawerBackdrop").addEventListener("click",closeCart);
$("checkoutButton").addEventListener("click",()=>{if(!cart.length){toast("Keranjang masih kosong.");return;}closeCart();$("checkoutBackdrop").classList.add("show");});
$("closeCheckout").addEventListener("click",()=>$("checkoutBackdrop").classList.remove("show"));
$("checkoutBackdrop").addEventListener("click",e=>{if(e.target===$("checkoutBackdrop"))$("checkoutBackdrop").classList.remove("show");});
$("checkoutForm").addEventListener("submit",async e=>{
  e.preventDefault();if(!cart.length){$("formMessage").textContent="Keranjang masih kosong.";return;}
  const form=new FormData(e.currentTarget);
  const payload={nama_pelanggan:String(form.get("nama_pelanggan")).trim(),nomor_hp:String(form.get("nomor_hp")).trim(),alamat:String(form.get("alamat")).trim(),items:cart.map(x=>({produk_id:x.id,jumlah:x.qty}))};
  const button=$("submitOrder");button.disabled=true;button.textContent="Mengirim...";
  $("formMessage").textContent="";
  try{
    const response=await fetch(`${API_URL}?aksi=pesanan`,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(payload)});
    const result=await response.json();
    if(!response.ok||result.status!==true)throw new Error(result.pesan||"Pesanan belum berhasil dikirim.");
    const orderId=result.data?.pesanan_id ?? result.data?.id ?? "";
    $("formMessage").textContent=`Pesanan berhasil dibuat! ${orderId?`ID Pesanan: ${orderId}`:"Terima kasih sudah memesan."}`;
    cart=[];renderCart();document.querySelector("form").reset();await loadProducts();
    setTimeout(()=>$("checkoutBackdrop").classList.remove("show"),2600);
  }catch(error){$("formMessage").textContent=error.message+" Pastikan API dan database aktif.";}
  finally{button.disabled=false;button.textContent="Kirim Pesanan";}
});
$("categoryFilters").addEventListener("click",e=>{const btn=e.target.closest("[data-category]");if(!btn)return;activeCategory=btn.dataset.category;document.querySelectorAll(".filter").forEach(x=>x.classList.toggle("active",x===btn));renderProducts();});
$("sortSelect").addEventListener("change",renderProducts);
$("menuToggle").addEventListener("click",()=>$("mainNav").classList.toggle("open"));
document.querySelectorAll("#mainNav a").forEach(a=>a.addEventListener("click",()=>$("mainNav").classList.remove("open")));
renderCart();loadProducts();

// ================================
// BUSINESS INSIGHT GOLDIES
// ================================

async function loadBusinessInsight() {
    try {
        // Mengambil ringkasan produk
        const responseProduk = await fetch('api.php?aksi=ringkasan');
        const hasilProduk = await responseProduk.json();

        if (hasilProduk.status) {
            document.getElementById('totalProduk').textContent =
                hasilProduk.data.total_produk;

            document.getElementById('totalStok').textContent =
                hasilProduk.data.total_stok;
        }

        // Mengambil statistik pesanan
        const responsePesanan = await fetch('api.php?aksi=statistik_pesanan');
        const hasilPesanan = await responsePesanan.json();

        if (hasilPesanan.status) {
            document.getElementById('totalPesanan').textContent =
                hasilPesanan.data.total_pesanan;

            document.getElementById('totalPendapatan').textContent =
                'Rp' + Number(hasilPesanan.data.total_pendapatan)
                    .toLocaleString('id-ID');

            document.getElementById('pesananMenunggu').textContent =
                hasilPesanan.data.pesanan_menunggu;

            document.getElementById('pesananSelesai').textContent =
                hasilPesanan.data.pesanan_selesai;
        }

        // Mengambil analisis produk terlaris
        const responseTerlaris = await fetch('api.php?aksi=produk_terlaris');
        const hasilTerlaris = await responseTerlaris.json();

        const elemenTerlaris = document.getElementById('produkTerlaris');

        if (hasilTerlaris.status && hasilTerlaris.data.length > 0) {
            const produk = hasilTerlaris.data[0];

            elemenTerlaris.textContent =
                produk.nama_produk + ' (' + produk.total_terjual + ' terjual)';
        } else {
            elemenTerlaris.textContent = 'Belum ada penjualan selesai';
        }
        

    } catch (error) {
        console.error('Gagal memuat Business Insight:', error);
    }
}

// Menjalankan Business Insight
loadBusinessInsight();