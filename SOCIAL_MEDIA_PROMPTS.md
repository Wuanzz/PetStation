# PetStation — Social Media Image Prompts

Tài liệu này tổng hợp các prompt sẵn sàng dùng với ChatGPT Image Generation (GPT-4o), dựa trên giao diện, dữ liệu seeder và tài nguyên ảnh hiện có của dự án PetStation. Phần prompt được viết bằng tiếng Anh để mô tả hình ảnh chính xác; các chuỗi chữ cần xuất hiện trên ảnh vẫn giữ nguyên tiếng Việt và được đặt trong dấu ngoặc kép.

## 1. Tổng quan nhận diện thương hiệu PetStation

### Định vị hình ảnh

PetStation là hệ sinh thái mua sắm và chăm sóc thú cưng tại Việt Nam: sản phẩm chính hãng, tư vấn theo nhu cầu từng bé, kết hợp đặt lịch Spa & Grooming trực tuyến. Hình ảnh nên truyền tải cảm giác **ấm áp, hiện đại, thân thiện, đáng tin cậy**, với chất lượng sắc nét như một chiến dịch studio thương mại điện tử thú cưng cao cấp tại Việt Nam.

### Bảng màu chuẩn

- **Warm Orange — `#F97316`**: màu chủ đạo cho logo, CTA, nhãn khuyến mãi và các điểm thu hút thị giác.
- **Trust Teal — `#0D9488`**: màu tạo cảm giác sạch sẽ, chuyên nghiệp, đặc biệt phù hợp với nội dung Spa.
- **Amber Accent — `#F59E0B`**: điểm nhấn nhỏ cho huy hiệu, tia sáng, icon hoặc chi tiết vui tươi.
- **Warm Cream — `#FAFAF9`**: nền trung tính ấm, giúp sản phẩm và thú cưng nổi bật mà không tạo cảm giác lạnh.
- Có thể phối thêm trắng sạch và xám slate đậm cho chữ; không để màu phụ lấn át bốn màu thương hiệu trên.

### Ngôn ngữ thị giác

- Ánh sáng mềm kiểu studio thương mại, bóng đổ sạch, chất liệu chân thực, độ tương phản vừa phải.
- Bố cục hiện đại, nhiều khoảng thở, bo góc mềm, họa tiết dấu chân tối giản; tránh cảm giác rối, hoạt hình quá trẻ con hoặc “phòng khám” lạnh lẽo.
- Thú cưng phải tự nhiên, khỏe mạnh, thân thiện; ưu tiên giống bản địa Việt Nam như Chó Cỏ Vàng, Chó Phú Quốc, Mèo Tam Thể và Mèo Mướp Ta.
- Logo chữ dùng đúng **“PetStation”** (chữ `Pet` màu slate đậm, `Station` màu cam nếu phù hợp). Không tự sáng tạo logo mới, không thêm thương hiệu hoặc watermark khác.
- Chữ trên ảnh ngắn, đúng chính tả tiếng Việt, có dấu, dễ đọc trên màn hình điện thoại. Giữ vùng an toàn khoảng 8% ở mọi cạnh.

### Dữ liệu thực tế nên ưu tiên khi dựng nội dung

- Nhóm danh mục chính: **Thức ăn & Dinh dưỡng**, **Phụ kiện & Đồ chơi**, **Chăm sóc & Vệ sinh**, **Y tế & Vitamin**; các nhóm con gồm hạt cho chó/mèo, pate & súp thưởng, vòng cổ & dây dắt, đồ chơi & trụ cào móng, sữa tắm & dưỡng lông, cát vệ sinh & khay.
- Sản phẩm dùng trong các prompt bên dưới: **Hạt Royal Canin Mini Adult cho chó trưởng thành**, **Pate cá ngừ và gà xé cho mèo**, **Bộ vòng cổ và dây dắt họa tiết cam**, **Bóng cao su phát tiếng bền chắc**. Đây đều là mục có thật trong seeder và có đường dẫn ảnh tương ứng trong `IMAGE_MANIFEST.md`.
- Dịch vụ Spa đang hoạt động: **Tắm vệ sinh cơ bản**, **Tắm khử mùi & Dưỡng lông mượt**, **Cắt tỉa tạo kiểu thẩm mỹ**, **Combo Spa toàn diện 7 bước**, **Vệ sinh tai – Cắt mài móng**, **Gói trị ve rận & Phục hồi da**.

---

## 2. Bộ 3 prompt tạo ảnh mạng xã hội

## Mẫu 1 — Poster giới thiệu hệ sinh thái PetStation

**Tỷ lệ:** 1:1 (khuyến nghị 2048 × 2048 px)  
**Mục đích:** Bài giới thiệu thương hiệu trên Facebook/Instagram, bài ghim đầu trang hoặc post khai trương chiến dịch.

### Prompt copy-paste

```text
Create a premium square 1:1 social media campaign poster for “PetStation”, a modern Vietnamese pet retail and professional grooming ecosystem. The image must look like high-end commercial pet e-commerce photography, warm, welcoming, trustworthy, crisp, and contemporary — not childish and not like a veterinary clinic.

COMPOSITION: Build a balanced hero scene with a gentle diagonal flow. Place a cheerful Vietnamese Yellow Native Dog (Chó Cỏ Vàng) and a sleek Phu Quoc Ridgeback on one side, and a friendly Vietnamese calico cat (Mèo Tam Thể) plus a Vietnamese tabby cat (Mèo Mướp Ta) on the other. Show natural Vietnamese breed features, realistic fur, bright healthy eyes, relaxed body language, and believable scale. In the center, create a clean curated product podium displaying four recognizable product types from the PetStation catalog: a premium adult-dog dry-food bag inspired by “Hạt Royal Canin Mini Adult cho chó trưởng thành”; a tuna-and-shredded-chicken cat pâté pouch/can inspired by “Pate cá ngừ và gà xé cho mèo”; an orange-pattern collar-and-leash set; and a durable colorful squeaky rubber ball. Keep packaging polished and plausible. Do not invent extra brand logos or unreadable packaging copy.

VISUAL STORY: Clearly communicate two connected services in one image. The foreground product display represents pet food and accessories. In the softly separated background, include a tasteful glimpse of a pristine professional PetStation Spa: a rounded teal grooming arch, folded cream towels, a stainless grooming table, soft bubbles, a brush and safe grooming tools. It should feel integrated, not like two unrelated images.

BRAND SYSTEM: Use PetStation’s exact core palette — warm orange #F97316 as the primary action color, trust teal #0D9488 for clean spa elements, amber #F59E0B for small highlights, and warm cream #FAFAF9 as the dominant background. Add restrained white and deep slate for contrast. Include subtle paw-print line motifs and softly rounded geometric panels. Use softbox key lighting, warm rim light, realistic contact shadows, clean materials, and premium product-retouching detail.

TEXT LAYOUT: Reserve generous negative space in the upper center. Render only the following Vietnamese copy, exactly as written, with correct accents and no additional text:
1. Small brand line: “PetStation”
2. Main headline: “TRỌN HỆ SINH THÁI CHO BÉ CƯNG”
3. Supporting line: “Sản phẩm chính hãng • Spa tận tâm • Đặt lịch tiện lợi”
4. Orange rounded CTA button: “KHÁM PHÁ NGAY”
Use a bold modern Vietnamese sans-serif typeface, excellent hierarchy, high legibility, and precise spelling. Keep all text inside an 8% safe margin.

OUTPUT: Square 1:1, ultra-sharp commercial advertising finish, social-feed readability, realistic pets and products, cohesive color grading, no watermark, no QR code, no random letters, no duplicated animals, no extra limbs, no distorted paws, no clutter, and no competing logos.
```

**Ghi chú sử dụng:** Nếu có ảnh sprite thú cưng thật, tải kèm 1–2 ảnh `happy.gif` hoặc khung hình PNG trích từ sprite để ChatGPT bám đúng màu lông và nét nhận diện. Khi cần ít nhân vật hơn, giữ Chó Cỏ Vàng và Mèo Tam Thể làm cặp đại diện.

**Gợi ý caption:**  
> Từ bữa ăn đủ chất, món đồ chơi yêu thích đến buổi Spa thư giãn — PetStation đồng hành cùng mọi khoảnh khắc của bé cưng. 🐾 Khám phá sản phẩm chính hãng và đặt lịch Spa trực tuyến ngay hôm nay! #PetStation #ThuCung #PetSpa #ChamSocThuCung

---

## Mẫu 2 — Poster bộ sản phẩm nổi bật / Best-Sellers

**Tỷ lệ:** 4:5 (khuyến nghị 2048 × 2560 px cho Instagram/Facebook); có thể yêu cầu bản 1:1 khi cần đăng đa nền tảng.  
**Mục đích:** Quảng bá sản phẩm nổi bật, carousel bán hàng, bài đẩy tương tác hoặc creative chuyển đổi.

### Prompt copy-paste

```text
Create a premium 4:5 vertical social-commerce poster for PetStation’s best-selling pet products in Vietnam. Use a sophisticated hybrid of photorealistic studio product photography and subtle 3D set design. The result should be colorful, highly scroll-stopping, clean, credible, and ready for a Facebook or Instagram sales campaign.

PRODUCTS — feature exactly four hero items, based on real PetStation catalog entries:
1. “Hạt Royal Canin Mini Adult cho chó trưởng thành” — a premium upright adult-dog dry-food bag, with several realistic kibble pieces arranged near the base.
2. “Pate cá ngừ và gà xé cho mèo” — a polished cat pâté pouch or can with a small ceramic tasting dish showing tuna and shredded chicken texture.
3. “Bộ vòng cổ và dây dắt họa tiết cam” — an orange-pattern collar and matching leash, neatly curved to create a visual leading line.
4. “Bóng cao su phát tiếng bền chắc” — a durable textured squeaky rubber ball providing a playful color accent.

If reference product images are attached, preserve each item’s exact silhouette, dominant colors, label placement, material, proportions, and identifiable packaging appearance. Do not replace the referenced products with generic substitutes. Do not fabricate claims, certifications, prices, discount percentages, or third-party logos.

COMPOSITION: Arrange the four products on staggered rounded podiums in a dynamic triangular hierarchy. The dog-food bag is the tallest anchor; the pâté is the secondary focal point; the orange collar and leash lead the eye around the display; the rubber ball balances the lower corner. Add a few controlled lifestyle props only: a cream ceramic pet bowl, a tiny amber sparkle, two or three kibble pieces, and one subtle paw-print shape. Maintain generous negative space and keep every product fully readable and unobstructed.

COLOR AND LIGHT: Dominant warm cream #FAFAF9 seamless studio background, bold warm orange #F97316 podium edges and CTA, trust teal #0D9488 secondary pedestal and badge, amber #F59E0B micro-accents. Use large diffused softbox lighting from upper left, gentle warm rim light, crisp realistic contact shadows, refined highlights on plastic, fabric, metal, and food packaging, premium e-commerce retouching, and high micro-detail without oversharpening.

TEXT LAYOUT: Place the brand and headline in the upper third, and two compact badges near the product display. Render only this Vietnamese text, exactly as written with correct accents:
1. “PetStation”
2. “BEST-SELLERS CHO BÉ CƯNG”
3. Badge: “100% CHÍNH HÃNG”
4. Badge: “GIAO NHANH”
5. Orange CTA: “MUA SẮM NGAY”
Use a bold geometric Vietnamese sans-serif, clean hierarchy, short lines, high contrast, and an 8% edge safe area. Make the two badges distinct but not oversized.

OUTPUT: 4:5 vertical poster, premium commercial product-ad quality, realistic materials, clear product separation, mobile-feed legibility, no animals blocking the products, no watermark, no QR code, no extra copy, no fake prices, no distorted packaging, no duplicated products, and no illegible pseudo-text.
```

**Ghi chú sử dụng:** Mẫu này đạt độ chính xác cao nhất khi tải kèm 1–2 ảnh sản phẩm. Nếu chỉ tải được hai ảnh, ưu tiên ảnh túi hạt và bộ vòng cổ/dây dắt; yêu cầu AI giữ nguyên sản phẩm tham chiếu và dùng hai món còn lại như đạo cụ phụ theo mô tả.

**Gợi ý caption:**  
> Những món được hội “boss” yêu thích đã tụ hội! Từ dinh dưỡng mỗi ngày đến phụ kiện cho giờ chơi thêm vui — PetStation cam kết hàng chính hãng, chọn lọc kỹ và giao nhanh. 🧡 #PetStation #BestSeller #DoDungThuCung #HangChinhHang

---

## Mẫu 3 — Banner/Poster dịch vụ Pet Spa & Grooming

**Tỷ lệ:** 16:9 (khuyến nghị 2560 × 1440 px cho banner/Zalo/Facebook); có thể đổi thành 1:1 cho bài đăng.  
**Mục đích:** Giới thiệu dịch vụ, kéo lượt đặt lịch Spa trực tuyến hoặc làm banner cho chiến dịch chăm sóc da lông.

### Prompt copy-paste

```text
Create a premium 16:9 horizontal campaign banner for “PetStation Spa”, a clean, gentle, professional pet spa and grooming service in Vietnam. The atmosphere must feel calm, hygienic, warm, reassuring, and modern — a boutique pet-care studio rather than a cold veterinary room.

SCENE AND STORY: Use a wide editorial composition divided naturally into three connected moments of one professional care journey, without hard collage borders. On the right, show the primary hero moment: a calm Vietnamese Yellow Native Dog (Chó Cỏ Vàng) standing safely on a professional grooming table while a groomer in a clean teal apron gently trims and brushes its coat. The groomer’s hands and tools must look anatomically correct, careful, and non-threatening. In the middle background, suggest a warm bathing station with soft foam, a handheld sprayer, pet-safe shampoo, and clean running water — representing “Tắm khử mùi & Dưỡng lông mượt”. Add a relaxed Vietnamese tabby cat (Mèo Mướp Ta) wrapped comfortably in a warm cream towel on a secure bench, waiting for gentle ear cleaning and nail care. Communicate expert bathing, blow-drying, brushing, trimming, ear cleaning, and nail grinding while keeping the scene elegant and uncluttered.

INTERIOR DESIGN: Rounded teal #0D9488 wall panels and cabinetry, warm cream #FAFAF9 walls and towels, orange #F97316 brand details and CTA, restrained amber #F59E0B highlights, white tile, brushed stainless-steel grooming surfaces, spotless glass, neatly organized sanitized tools, a small green plant, and subtle paw-print graphics. Use soft natural window light mixed with diffused studio light, gentle steam and bokeh, realistic fur detail, clean reflections, and warm skin tones. Avoid excessive foam, cages, restraints, medical symbols, harsh fluorescent lighting, or unsafe equipment.

LAYOUT: Reserve the left 40% as a clean warm-cream-to-teal gradient text zone with subtle depth. Keep the right 60% for the grooming story. Place a small PetStation paw icon near the brand name only if it remains simple and legible. Preserve an 8% safe margin for mobile and banner crops.

TEXT: Render only the following Vietnamese copy, exactly as written, with perfect accents and no additional text:
1. “PetStation Spa”
2. Main headline: “SPA TẬN TÂM — BÉ THÊM RẠNG RỠ”
3. Supporting line: “Tắm sạch • Dưỡng lông • Cắt tỉa chuyên nghiệp”
4. Small trust line: “Quy trình nhẹ nhàng theo cân nặng & tình trạng da lông”
5. Orange CTA button: “ĐẶT LỊCH TRỰC TUYẾN”
Use a modern bold Vietnamese sans-serif, high contrast, clean line breaks, and clear hierarchy. Ensure the CTA is immediately visible.

OUTPUT: 16:9 horizontal social banner, photorealistic premium commercial finish, clean professional grooming workflow, relaxed healthy pets, accurate hands and tools, no watermark, no QR code, no extra copy, no medical claims, no distressed animals, no cages, no clutter, no duplicated limbs, and no unreadable pseudo-text.
```

**Ghi chú sử dụng:** Có thể thay Chó Cỏ Vàng bằng Chó Phú Quốc hoặc thay Mèo Mướp bằng Mèo Tam Thể nếu ảnh tham chiếu phù hợp hơn. Với bài quảng bá một gói cụ thể, đổi dòng phụ thành đúng tên dịch vụ đang hoạt động, ví dụ **“Combo Spa toàn diện 7 bước”** hoặc **“Vệ sinh tai – Cắt mài móng”**; không tự thêm cam kết điều trị y khoa.

**Gợi ý caption:**  
> Một buổi chăm sóc nhẹ nhàng, sạch sẽ và đúng nhu cầu sẽ giúp bé thoải mái hơn mỗi ngày. ✂️🛁 Chọn gói phù hợp theo cân nặng, tình trạng da lông và đặt lịch PetStation Spa trực tuyến để không phải chờ lâu. #PetStationSpa #PetGrooming #DatLichSpa #ChamSocDaLong

---

## 3. Hướng dẫn dùng kèm ảnh tham chiếu (Image-to-Image)

1. Chọn **1–2 ảnh rõ nét** đúng với nội dung cần tạo:
   - Ảnh sản phẩm: `storage/app/public/products/`
   - Ảnh linh vật/thú cưng: `public/images/pets/` (chọn giống, rồi ưu tiên file `happy.gif` hoặc `idle.gif`)
   - Ảnh dịch vụ Spa nếu cần: `storage/app/public/spa-services/`
2. Kéo thả ảnh vào cùng cuộc trò chuyện ChatGPT, sau đó dán nguyên prompt tương ứng. Nên tải ảnh sản phẩm trước rồi ảnh thú cưng để dễ mô tả vai trò của từng ảnh.
3. Thêm đoạn chỉ dẫn sau vào cuối prompt:

```text
REFERENCE IMAGE INSTRUCTIONS: Use attached image 1 as the exact visual reference for the product/packaging and attached image 2 as the exact visual reference for the pet or mascot. Preserve their recognizable silhouette, proportions, colors, markings, materials, and key details. Integrate them naturally into the requested PetStation composition and lighting; do not redesign, recolor, relabel, or replace them. The reference images define appearance only — follow the prompt for layout, background, typography, and aspect ratio.
```

4. Nếu ChatGPT làm sai chữ, yêu cầu chỉnh riêng bằng câu: **“Keep the entire image unchanged. Correct only the Vietnamese text to exactly: ‘…’.”** Nếu vẫn sai, tạo bản không chữ rồi thêm chữ bằng công cụ thiết kế; không nên yêu cầu tạo lại toàn bộ bố cục.
5. Nếu dùng GIF, ChatGPT có thể chỉ lấy một khung hình. Hãy chọn GIF có dáng rõ, ít nhòe; hoặc xuất một khung hình PNG trước khi tải lên để kiểm soát diện mạo tốt hơn.

### Gợi ý file tham chiếu cụ thể

- Sản phẩm dinh dưỡng: `storage/app/public/products/hat-royal-canin-mini-adult-cho-cho-truong-thanh.png`
- Pate cho mèo: `storage/app/public/products/pate-ca-ngu-va-ga-xe-cho-meo.png`
- Phụ kiện: `storage/app/public/products/bo-vong-co-va-day-dat-hoa-tiet-cam.png`
- Đồ chơi: `storage/app/public/products/bong-cao-su-phat-tieng-ben-chac.png`
- Chó Cỏ Vàng: `public/images/pets/cho_co_vang/happy.gif`
- Chó Phú Quốc: `public/images/pets/phu_quoc/happy.gif`
- Mèo Tam Thể: `public/images/pets/meo_tam_the/happy.gif`
- Mèo Mướp Ta: `public/images/pets/meo_muop/happy.gif`

> Mẹo: Mỗi lượt chỉ nên dùng tối đa 1–2 ảnh tham chiếu có vai trò rõ ràng. Quá nhiều ảnh dễ khiến AI trộn nhãn bao bì, màu lông hoặc tỷ lệ sản phẩm.
