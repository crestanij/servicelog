import AdminUserController from './AdminUserController'
import AdminLoginLogController from './AdminLoginLogController'
import AdminIntegrationController from './AdminIntegrationController'
import AdminAboutController from './AdminAboutController'
const Admin = {
    AdminUserController: Object.assign(AdminUserController, AdminUserController),
AdminLoginLogController: Object.assign(AdminLoginLogController, AdminLoginLogController),
AdminIntegrationController: Object.assign(AdminIntegrationController, AdminIntegrationController),
AdminAboutController: Object.assign(AdminAboutController, AdminAboutController),
}

export default Admin