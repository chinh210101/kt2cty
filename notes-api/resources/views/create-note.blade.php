<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản Lý Ghi Chú - API CRUD</title>
    
    <!-- CSS -->
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
    </style>
</head>
<body>
    <div class="container">
        <header>
            <h1>
                <i class="fas fa-sticky-note"></i>
                Quản Lý Ghi Chú
            </h1>
            <p class="subtitle">Tạo, chỉnh sửa và quản lý ghi chú của bạn</p>
        </header>

        <!-- Thông báo -->
        <div class="success-message" id="successAlert">
            <i class="fas fa-check-circle"></i>
            <span id="successMessage"></span>
        </div>

        <div class="error-message" id="errorAlert">
            <i class="fas fa-exclamation-circle"></i>
            <span id="errorMessage"></span>
        </div>

        <!-- Form -->
        <div class="form-container">
            <form id="noteForm">
                <input type="hidden" id="noteId" value="">
                
                <div class="form-group">
                    <label for="title">
                        <i class="fas fa-heading"></i>
                        Tiêu đề <span style="color: #e74c3c;">*</span>
                    </label>
                    <input type="text" id="title" name="title" placeholder="Nhập tiêu đề..." required>
                    <div class="char-counter" id="titleCharCount">0/255</div>
                    <div class="error-message" id="titleError" style="display: none; margin-top: 10px;"></div>
                </div>

                <div class="form-group">
                    <label for="content">
                        <i class="fas fa-edit"></i>
                        Nội dung
                    </label>
                    <textarea id="content" name="content" placeholder="Nhập nội dung..." rows="5"></textarea>
                    <div class="char-counter" id="contentCharCount">0 ký tự</div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-secondary" id="cancelBtn" style="display:none;">
                        <i class="fas fa-times"></i> Hủy
                    </button>
                    <button type="submit" id="submitBtn">
                        <i class="fas fa-plus-circle"></i> Tạo Ghi Chú
                    </button>
                </div>
            </form>
        </div>

        <!-- Danh sách ghi chú -->
        <div class="notes-section">
            <div class="section-header">
                <h2>
                    <i class="fas fa-list"></i>
                    Danh sách ghi chú
                </h2>
                <div class="note-count" id="noteCount">0 ghi chú</div>
            </div>
            
            <div id="notesList">
                <div class="loading">
                    <div class="spinner"></div>
                    <p>Đang tải...</p>
                </div>
            </div>
        </div>

        <footer class="page-footer">
            <p>© 2023 Quản Lý Ghi Chú</p>
        </footer>
    </div>

    <!-- JavaScript -->
    <script>
        // API Base URL - Thay đổi nếu cần
        const API_BASE_URL = '{{ url("/api/notes") }}';
        let notesData = []; // Lưu trữ dữ liệu tạm thời nếu API không hoạt động
        
        // DOM Elements
        const noteForm = document.getElementById('noteForm');
        const noteIdInput = document.getElementById('noteId');
        const titleInput = document.getElementById('title');
        const contentInput = document.getElementById('content');
        const submitBtn = document.getElementById('submitBtn');
        const cancelBtn = document.getElementById('cancelBtn');
        const notesList = document.getElementById('notesList');
        const noteCount = document.getElementById('noteCount');
        const successAlert = document.getElementById('successAlert');
        const errorAlert = document.getElementById('errorAlert');
        const successMessage = document.getElementById('successMessage');
        const errorMessage = document.getElementById('errorMessage');
        const titleError = document.getElementById('titleError');
        
        // Đếm ký tự
        function updateCharCount() {
            document.getElementById('titleCharCount').textContent = `${titleInput.value.length}/255`;
            document.getElementById('contentCharCount').textContent = `${contentInput.value.length} ký tự`;
        }
        
        titleInput.addEventListener('input', updateCharCount);
        contentInput.addEventListener('input', updateCharCount);
        
        // Tải danh sách khi trang được tải
        document.addEventListener('DOMContentLoaded', function() {
            loadNotes();
            updateCharCount();
        });
        
        // Xử lý submit form
        noteForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            titleError.style.display = 'none';
            
            const noteId = noteIdInput.value;
            const url = noteId ? `${API_BASE_URL}/${noteId}` : API_BASE_URL;
            const method = noteId ? 'PUT' : 'POST';
            
            const noteData = {
                title: titleInput.value,
                content: contentInput.value
            };
            
            // Thêm CSRF token nếu dùng Laravel
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
            
            try {
                const response = await fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || ''
                    },
                    body: JSON.stringify(noteData)
                });
                
                const data = await response.json();
                
                if (data.status) {
                    showSuccess(noteId ? 'Cập nhật thành công!' : 'Tạo thành công!');
                    resetForm();
                    loadNotes();
                } else {
                    showError(data.message || 'Đã xảy ra lỗi');
                    if (data.errors && data.errors.title) {
                        titleError.textContent = data.errors.title[0];
                        titleError.style.display = 'block';
                    }
                }
            } catch (error) {
                console.error('Error:', error);
                // Nếu API không hoạt động, dùng dữ liệu tạm thời
                if (noteId) {
                    updateNoteLocally(noteId, noteData);
                } else {
                    addNoteLocally(noteData);
                }
                showSuccess(noteId ? 'Cập nhật thành công (local)!' : 'Tạo thành công (local)!');
                resetForm();
            }
        });
        
        // Hủy chỉnh sửa
        cancelBtn.addEventListener('click', resetForm);
        
        // Tải danh sách ghi chú
        async function loadNotes() {
            try {
                const response = await fetch(API_BASE_URL, {
                    headers: {
                        'Accept': 'application/json'
                    }
                });
                
                if (!response.ok) {
                    throw new Error('API error');
                }
                
                const data = await response.json();
                
                if (data.status) {
                    notesData = data.data;
                    renderNotes(notesData);
                } else {
                    showError('Không thể tải danh sách');
                    renderEmptyState();
                }
            } catch (error) {
                console.log('Using local data due to API error:', error);
                // Nếu API lỗi, hiển thị dữ liệu tạm thời
                if (notesData.length === 0) {
                    renderEmptyState('API chưa sẵn sàng. Vui lòng tạo ghi chú mới.');
                } else {
                    renderNotes(notesData);
                }
            }
        }
        
        // Hiển thị danh sách
        function renderNotes(notes) {
            noteCount.textContent = `${notes.length} ghi chú`;
            
            if (notes.length === 0) {
                renderEmptyState();
                return;
            }
            
            let html = '';
            notes.forEach(note => {
                const date = new Date(note.created_at || new Date());
                const formattedDate = date.toLocaleDateString('vi-VN');
                
                html += `
                <div class="note-card">
                    <div class="note-title">${escapeHtml(note.title)}</div>
                    <div class="note-content">${note.content ? escapeHtml(note.content).replace(/\n/g, '<br>') : '<em style="color: #95a5a6;">Không có nội dung</em>'}</div>
                    <div class="note-meta">
                        <i class="far fa-clock"></i>
                        ${formattedDate}
                    </div>
                    <div class="note-actions">
                        <button class="btn-warning" onclick="editNote(${note.id}, '${escapeJs(note.title)}', '${escapeJs(note.content || '')}')">
                            <i class="fas fa-edit"></i> Sửa
                        </button>
                        <button class="btn-danger" onclick="deleteNote(${note.id})">
                            <i class="fas fa-trash"></i> Xóa
                        </button>
                    </div>
                </div>
                `;
            });
            
            notesList.innerHTML = html;
        }
        
        // Trạng thái rỗng
        function renderEmptyState(message = 'Chưa có ghi chú nào. Hãy tạo ghi chú đầu tiên!') {
            notesList.innerHTML = `
                <div class="empty-state">
                    <i class="fas fa-sticky-note"></i>
                    <h3>${message}</h3>
                </div>
            `;
            noteCount.textContent = '0 ghi chú';
        }
        
        // Chỉnh sửa ghi chú
        window.editNote = function(id, title, content) {
            noteIdInput.value = id;
            titleInput.value = title;
            contentInput.value = content;
            submitBtn.innerHTML = '<i class="fas fa-save"></i> Cập Nhật';
            submitBtn.className = 'btn-warning';
            cancelBtn.style.display = 'flex';
            
            updateCharCount();
            titleInput.focus();
            
            document.querySelector('.form-container').scrollIntoView({ behavior: 'smooth' });
        };
        
        // Xóa ghi chú
        window.deleteNote = async function(id) {
            if (!confirm('Bạn có chắc muốn xóa ghi chú này?')) return;
            
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                const response = await fetch(`${API_BASE_URL}/${id}`, {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || ''
                    }
                });
                
                const data = await response.json();
                
                if (data.status) {
                    showSuccess('Xóa thành công!');
                    loadNotes();
                } else {
                    showError(data.message || 'Không thể xóa');
                }
            } catch (error) {
                console.error('Error:', error);
                // Xóa local
                notesData = notesData.filter(note => note.id !== id);
                showSuccess('Xóa thành công (local)!');
                loadNotes();
            }
        };
        
        // Thêm ghi chú local
        function addNoteLocally(noteData) {
            const newNote = {
                id: Date.now(),
                title: noteData.title,
                content: noteData.content,
                created_at: new Date().toISOString()
            };
            notesData.unshift(newNote);
            renderNotes(notesData);
        }
        
        // Cập nhật ghi chú local
        function updateNoteLocally(id, noteData) {
            const index = notesData.findIndex(note => note.id == id);
            if (index !== -1) {
                notesData[index] = {
                    ...notesData[index],
                    title: noteData.title,
                    content: noteData.content
                };
                renderNotes(notesData);
            }
        }
        
        // Reset form
        function resetForm() {
            noteForm.reset();
            noteIdInput.value = '';
            submitBtn.innerHTML = '<i class="fas fa-plus-circle"></i> Tạo Ghi Chú';
            submitBtn.className = '';
            cancelBtn.style.display = 'none';
            titleError.style.display = 'none';
            updateCharCount();
        }
        
        // Hiển thị thông báo thành công
        function showSuccess(message) {
            successMessage.textContent = message;
            successAlert.style.display = 'flex';
            errorAlert.style.display = 'none';
            
            setTimeout(() => {
                successAlert.style.display = 'none';
            }, 5000);
        }
        
        // Hiển thị thông báo lỗi
        function showError(message) {
            errorMessage.textContent = message;
            errorAlert.style.display = 'flex';
            successAlert.style.display = 'none';
            
            setTimeout(() => {
                errorAlert.style.display = 'none';
            }, 5000);
        }
        
        // Escape HTML
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Escape JS
        function escapeJs(text) {
            return text
                .replace(/\\/g, '\\\\')
                .replace(/'/g, "\\'")
                .replace(/"/g, '\\"')
                .replace(/\n/g, '\\n');
        }
    </script>
    
    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
</body>
</html>