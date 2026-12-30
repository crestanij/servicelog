import AdminUserController from './AdminUserController'
import AdminLoginLogController from './AdminLoginLogController'
import AdminAboutController from './AdminAboutController'
const Admin = {
    AdminUserController: Object.assign(AdminUserController, AdminUserController),
AdminLoginLogController: Object.assign(AdminLoginLogController, AdminLoginLogController),
AdminAboutController: Object.assign(AdminAboutController, AdminAboutController),
}

export default Admin