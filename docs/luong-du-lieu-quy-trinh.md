# Luồng đi của dữ liệu: Quy trình Nghỉ phép & Phê duyệt mua hàng

Sơ đồ dùng cú pháp Mermaid, xem trực tiếp trên GitHub hoặc các trình soạn Markdown có hỗ trợ Mermaid.

## 0. Quy ước chung

- **Luồng duyệt (workflow)** được cấu hình trong bảng `workflows` / `workflow_steps` (Admin chỉnh trên màn Workflow Builder). Mỗi bước gắn một vai trò.
- **Bước "manager"** nghĩa là **quản lý trực tiếp (line manager)** của người gửi, lấy từ `users.manager_id`. Nếu quản lý đang nghỉ phép (đơn nghỉ đã duyệt bao trùm hôm nay) hoặc bị khoá, người duyệt chuyển lên quản lý cấp trên, cứ thế đi lên. Không còn ai khả dụng thì chỉ Admin duyệt được.
- **Các bước khác** theo vai trò (HR, Mua hàng, Cấp phê duyệt...): bất kỳ người có vai trò đó đều duyệt được.
- **Admin** luôn duyệt thay được.
- Mọi thay đổi trạng thái đều được ghi vào `audit_logs` (tự động qua trait `Auditable`). Lịch sử thao tác duyệt nằm ở `approval_histories`.

Bảng dữ liệu liên quan:

| Bảng | Vai trò trong luồng |
|---|---|
| `users` | Người gửi, người duyệt; cột `manager_id` là quản lý trực tiếp |
| `leave_requests` | Đơn nghỉ phép (loại, ngày, số ngày, trạng thái) |
| `leave_balances` | Quỹ phép năm theo từng năm (`total_days`, `used_days`) |
| `purchases`, `purchase_items`, `purchase_quotations` | Đề xuất mua hàng, vật tư, báo giá |
| `approval_requests` | Một lần đi duyệt: bước hiện tại (`current_step`), người đang duyệt (`current_approver_id`), trạng thái |
| `approval_histories` | Từng thao tác: gửi, duyệt, từ chối, huỷ, chuyển người duyệt |
| `inventory_transactions`, `products` | Nhập kho khi nhận hàng, cộng tồn kho |
| `ai_logs` | Kết quả AI Agent (LeaveAgent, ProcurementAgent) |
| `audit_logs` | Nhật ký thay đổi dữ liệu |

---

## 1. Quy trình xin nghỉ phép

### 1.1 Sơ đồ trình tự

```mermaid
sequenceDiagram
    autonumber
    actor NV as Nhân viên (người gửi)
    participant SYS as Hệ thống
    participant QL as Quản lý trực tiếp
    participant QL2 as Quản lý cấp trên (nếu QL nghỉ)
    participant HR as Nhân sự (HR)
    participant AI as LeaveAgent (AI)

    NV->>SYS: Gửi đơn (loại nghỉ, từ ngày, đến ngày, lý do, đính kèm)
    SYS->>SYS: Tính số ngày làm việc (bỏ T7, CN; nửa ngày)
    SYS->>SYS: Kiểm tra quỹ phép năm (leave_balances + đơn đang chờ)
    SYS->>SYS: Kiểm tra trùng lịch với đơn pending/approved của chính mình
    SYS->>SYS: INSERT leave_requests (status = pending)
    SYS->>SYS: INSERT approval_requests (step 1, current_approver_id = QL khả dụng)
    SYS->>SYS: INSERT approval_histories (submitted)
    SYS-->>AI: Đẩy job phân tích (queue)
    AI->>SYS: INSERT ai_logs (cảnh báo trùng lịch, quỹ phép)

    alt Quản lý trực tiếp đang nghỉ phép
        SYS->>SYS: Đi lên chuỗi manager_id, chọn QL2 khả dụng
        SYS->>SYS: UPDATE approval_requests.current_approver_id = QL2
        SYS->>SYS: INSERT approval_histories (reassigned)
    end

    QL2->>SYS: Duyệt bước 1
    SYS->>SYS: INSERT approval_histories (approved)
    SYS->>SYS: UPDATE approval_requests.current_step = 2 (HR)

    HR->>SYS: Duyệt bước 2 (cuối)
    SYS->>SYS: INSERT approval_histories (approved)
    SYS->>SYS: UPDATE approval_requests.status = approved
    SYS->>SYS: UPDATE leave_requests.status = approved
    SYS->>SYS: UPDATE leave_balances.used_days += days (chỉ nghỉ phép năm)
    SYS-->>NV: Thông báo đơn đã duyệt
```

### 1.2 Luồng dữ liệu và các nhánh quyết định

```mermaid
flowchart TD
    A([Nhân viên gửi đơn]) --> B{Hợp lệ?<br/>đủ quỹ phép, không trùng lịch}
    B -- Không --> B1[[Báo lỗi, không ghi dữ liệu]]
    B -- Có --> C[(leave_requests<br/>status = pending)]
    C --> D[(approval_requests<br/>step 1 · người duyệt = QL trực tiếp)]
    D --> E{QL trực tiếp<br/>đang nghỉ phép hôm nay<br/>hoặc bị khoá?}
    E -- Không --> F[QL trực tiếp duyệt / từ chối]
    E -- Có --> G{QL cấp trên khả dụng?}
    G -- Có --> G1[(approval_histories: reassigned)]
    G1 --> F2[QL cấp trên duyệt / từ chối]
    G -- Không --> G2[Chờ Admin xử lý]
    F --> H{Quyết định}
    F2 --> H
    G2 --> H
    H -- Từ chối --> R[(leave_requests<br/>status = rejected)]
    H -- Duyệt --> I[(approval_requests<br/>step 2 · vai trò HR)]
    I --> J{HR duyệt}
    J -- Từ chối --> R
    J -- Duyệt --> K[(approval_requests<br/>status = approved)]
    K --> L[(leave_requests<br/>status = approved)]
    L --> M{Loại nghỉ = phép năm?}
    M -- Có --> N[(leave_balances<br/>used_days += days)]
    M -- Không --> O([Kết thúc])
    N --> O
    C -. NV tự huỷ khi đang pending .-> X[(approval_requests + leave_requests<br/>status = cancelled)]
```

### 1.3 Điểm cần lưu ý khi đọc luồng

- **Người duyệt bước 1 được tính lại khi quản lý bắt đầu nghỉ**: đơn đang chờ không cần gửi lại, hệ thống đồng bộ khi có người mở danh sách chờ duyệt, mở chi tiết đơn hoặc thao tác duyệt. Mỗi lần chuyển đều ghi một dòng `reassigned` trong `approval_histories`.
- **Bước HR (bước 2)** vẫn là một bước theo vai trò trong workflow `leave`, chưa được gắn người cụ thể. Đây là cấu hình có sẵn, xem phần câu hỏi ở cuối tài liệu.
- **Quỹ phép chỉ bị trừ khi đơn được duyệt xong** và loại nghỉ là phép năm. Đơn đang chờ chỉ được giữ chỗ khi kiểm tra quỹ (tính trong `LeaveService::availableDays`).

---

## 2. Quy trình phê duyệt mua hàng

### 2.1 Sơ đồ trình tự

```mermaid
sequenceDiagram
    autonumber
    actor KHO as Thủ kho (người lập đề xuất)
    participant SYS as Hệ thống
    participant MH as Mua hàng / Kế toán
    participant CAP as Cấp phê duyệt (Ban Giám đốc)
    participant AI as ProcurementAgent (AI)
    actor KHO2 as Thủ kho (nhập kho)

    KHO->>SYS: Tạo đề xuất (NCC, vật tư, số lượng, đơn giá, báo giá)
    SYS->>SYS: INSERT purchases (status = draft, total = Σ thành tiền)
    SYS->>SYS: INSERT purchase_items, purchase_quotations
    SYS-->>AI: Phân tích báo giá và ngân sách (queue)
    AI->>SYS: INSERT ai_logs

    KHO->>SYS: Gửi phê duyệt
    SYS->>SYS: INSERT approval_requests (workflow purchase, step 1)
    SYS->>SYS: INSERT approval_histories (submitted)
    SYS->>SYS: UPDATE purchases.status = pending_approval

    MH->>SYS: Duyệt bước 1 (kiểm tra báo giá, ngân sách)
    SYS->>SYS: INSERT approval_histories (approved)
    SYS->>SYS: UPDATE approval_requests.current_step = 2

    CAP->>SYS: Duyệt bước 2 (cuối)
    SYS->>SYS: INSERT approval_histories (approved)
    SYS->>SYS: UPDATE approval_requests.status = approved
    SYS->>SYS: UPDATE purchases.status = ordered

    KHO2->>SYS: Xác nhận nhận hàng (receive)
    loop Mỗi dòng vật tư trong purchase_items
        SYS->>SYS: INSERT inventory_transactions (type = in, reference = purchase)
        SYS->>SYS: UPDATE products.quantity += quantity (khoá dòng khi cập nhật)
    end
    SYS->>SYS: UPDATE purchases.status = received
```

### 2.2 Luồng dữ liệu và các nhánh quyết định

```mermaid
flowchart TD
    A([Thủ kho tạo đề xuất]) --> B[(purchases<br/>status = draft)]
    B --> B1[(purchase_items · purchase_quotations)]
    B1 --> AI[(ai_logs · ProcurementAgent)]
    B --> S{Gửi phê duyệt?}
    S -- Chưa --> B
    S -- Có --> C[(purchases<br/>status = pending_approval)]
    C --> D[(approval_requests<br/>step 1 · vai trò Mua hàng)]
    D --> E{Mua hàng duyệt?}
    E -- Từ chối --> R[(purchases<br/>status = cancelled)]
    E -- Duyệt --> F[(approval_requests<br/>step 2 · vai trò Cấp phê duyệt)]
    F --> G{Cấp phê duyệt duyệt?}
    G -- Từ chối --> R
    G -- Duyệt --> H[(purchases<br/>status = ordered)]
    H --> I{Thủ kho xác nhận nhận hàng?}
    I -- Có --> J[(inventory_transactions<br/>type = in, từng dòng)]
    J --> K[(products.quantity += số lượng)]
    K --> L[(purchases<br/>status = received)]
    L --> Z([Kết thúc])
    C -. Người gửi huỷ khi đang chờ .-> B
```

### 2.3 Quy tắc trạng thái đơn mua

| Trạng thái (`purchases.status`) | Ý nghĩa | Chuyển sang khi |
|---|---|---|
| `draft` | Đang soạn, sửa được | Tạo mới; người gửi huỷ luồng duyệt |
| `pending_approval` | Đang đi duyệt | Gửi phê duyệt |
| `ordered` | Đã được duyệt, chờ hàng về | Bước duyệt cuối được duyệt |
| `received` | Đã nhập kho | Thủ kho xác nhận nhận hàng |
| `cancelled` | Bị từ chối | Có người từ chối ở bất kỳ bước nào |

Thay đổi so với trước đây: đơn từng bị chuyển sang `ordered` ngay khi gửi duyệt, nên màn hình hiển thị sai khi đơn vẫn đang chờ. Nay đơn chỉ chuyển sang `ordered` khi đã duyệt xong.

---

## 3. Dữ liệu thay đổi khi nào (tóm tắt)

| Sự kiện | Bảng bị ghi | Ghi chú |
|---|---|---|
| Gửi đơn nghỉ | `leave_requests`, `approval_requests`, `approval_histories`, `ai_logs` (qua queue), `audit_logs` | Người duyệt bước 1 được xác định tại thời điểm gửi |
| Quản lý nghỉ phép khi đơn đang chờ | `approval_requests.current_approver_id`, `approval_histories` (reassigned) | Đồng bộ khi mở danh sách, chi tiết đơn hoặc duyệt |
| Duyệt xong đơn nghỉ phép năm | `leave_requests`, `leave_balances.used_days`, `approval_requests` | Trừ quỹ đúng năm của đơn |
| Gửi đề xuất mua | `purchases`, `approval_requests`, `approval_histories` | Đơn chuyển `pending_approval` |
| Duyệt xong đề xuất mua | `purchases` (`ordered`), `approval_requests` | Mở quyền nhập kho |
| Nhận hàng | `inventory_transactions`, `products.quantity`, `purchases` (`received`) | Cộng tồn kho từng dòng, có khoá dòng |
| Đổi quản lý của nhân viên | `users.manager_id`, `audit_logs` | Đơn đang chờ bước quản lý được tính lại khi có người mở danh sách, chi tiết hoặc duyệt đơn |

---

## 4. Câu hỏi cần CTO xác nhận

1. **Bước HR trong đơn nghỉ**: hiện workflow còn bước thứ hai là HR. Yêu cầu nêu người duyệt là quản lý trực tiếp, nên có cần bỏ bước HR không, hay HR chỉ để ghi nhận?
2. **Quản lý trực tiếp của người đứng đầu** (Ban Giám đốc trong dữ liệu demo) hiện để trống. Khi chuỗi quản lý hết người khả dụng, đơn chuyển cho Admin. Có đúng ý không?
3. **Quy trình mua hàng** hiện duyệt theo vai trò (Mua hàng → Cấp phê duyệt), không theo quản lý trực tiếp. Điều 2.1 trong trao đổi có áp dụng cho mua hàng không?
