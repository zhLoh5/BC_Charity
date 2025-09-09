// SPDX-License-Identifier: MIT
pragma solidity ^0.8.20;

contract CharityContract {
    uint public projectCount = 0;

    struct Project {
        uint id;
        address payable owner;
        string title;
        string description;
        uint goalAmount;
        uint amountRaised;   
        uint amountSpent;    
        bool isActive;
    }

    mapping(uint => Project) public projects;

    struct Expense {
        uint256 id;
        uint256 projectId;
        uint256 withdrawalId;   
        address vendor;
        uint256 amount;
        string  memo;
        string  proofURI;
        uint256 ts;
        bytes32 payTxHash;
    }

    uint256 public expenseCount;
    mapping(uint256 => Expense) public expenses;

    address public admin;
    mapping(address => bool) public approvers; 

    modifier onlyAdmin() {
        require(msg.sender == admin, "NOT_ADMIN");
        _;
    }

    modifier onlyProjectOwner(uint _projectId) {
        require(_projectId > 0 && _projectId <= projectCount, "bad id");
        require(projects[_projectId].owner == msg.sender, "NOT_OWNER");
        _;
    }

    event ExpenseRecorded(
        uint256 indexed expenseId,
        uint256 indexed projectId,
        uint256  withdrawalId,
        address indexed vendor,
        uint256 amount,
        string  memo,
        string  proofURI,
        address operator,
        bytes32 payTxHash
    );

    event ProjectCreated(
        uint indexed projectId,
        address indexed owner,
        string title,
        uint goalAmount
    );

    event DonationReceived(
        uint indexed projectId,
        address indexed donor,
        uint amount
    );

    event VendorPaid(
        uint indexed projectId,
        address indexed vendor,
        uint amountWei,
        string memo
    );

    constructor() {
        admin = msg.sender;
        approvers[msg.sender] = true;
    }

    function setAdmin(address a) external onlyAdmin {
        require(a != address(0), "BAD_ADMIN");
        admin = a;
        approvers[a] = true; 
    }

    function setApprover(address a, bool ok) external onlyAdmin {
        approvers[a] = ok;
    }

    function createProject(
        string memory _title,
        string memory _description,
        uint _goalAmount
    ) public {
        projectCount++;
        projects[projectCount] = Project({
            id:               projectCount,
            owner:            payable(msg.sender),
            title:            _title,
            description:      _description,
            goalAmount:       _goalAmount,
            amountRaised:     0,
            amountSpent:      0,
            isActive:         true
        });
        emit ProjectCreated(projectCount, msg.sender, _title, _goalAmount);
    }

    function donate(uint _projectId) public payable {
        require(_projectId > 0 && _projectId <= projectCount, "Invalid projectId");
        Project storage project = projects[_projectId];
        require(project.isActive, "Project is not active");
        require(msg.value > 0, "Donation must be greater than 0");

        project.amountRaised += msg.value;
        emit DonationReceived(_projectId, msg.sender, msg.value);
    }

    
    function getAvailableBalance(uint _projectId) public view returns (uint) {
        require(_projectId > 0 && _projectId <= projectCount, "bad id");
        Project storage p = projects[_projectId];
        if (!p.isActive) return 0;
        unchecked {
            if (p.amountRaised <= p.amountSpent) return 0;
            return p.amountRaised - p.amountSpent;
        }
    }

   
    function payVendor(
        uint256 _projectId,
        address payable _vendor,
        uint256 _amountWei,
        string  calldata _memo,
        string  calldata _proofURI
    ) external onlyProjectOwner(_projectId) {
        require(_vendor != address(0), "bad vendor");
        require(_amountWei > 0, "amount=0");
        require(projects[_projectId].isActive, "inactive");

        uint avail = getAvailableBalance(_projectId);
        require(avail >= _amountWei, "insufficient balance");

       
        projects[_projectId].amountSpent += _amountWei;

        (bool ok, ) = _vendor.call{value: _amountWei}("");
        require(ok, "transfer failed");

        expenseCount++;
        expenses[expenseCount] = Expense({
            id:           expenseCount,
            projectId:    _projectId,
            withdrawalId: 0,           
            vendor:       _vendor,
            amount:       _amountWei,
            memo:         _memo,
            proofURI:     _proofURI,
            ts:           block.timestamp,
            payTxHash:    bytes32(0)
        });

        emit VendorPaid(_projectId, _vendor, _amountWei, _memo);
        emit ExpenseRecorded(
            expenseCount,
            _projectId,
            0,
            _vendor,
            _amountWei,
            _memo,
            _proofURI,
            msg.sender,
            bytes32(0)
        );
    }

   
    function getProject(uint _projectId) public view returns (
        uint,
        address,
        string memory,
        string memory,
        uint,
        uint,
        bool
    ) {
        Project memory p = projects[_projectId];
        return (
            p.id,
            p.owner,
            p.title,
            p.description,
            p.goalAmount,
            p.amountRaised,
            p.isActive
        );
    }

    function getAllProjectsCount() public view returns (uint) {
        return projectCount;
    }

    function canDonate(uint _projectId) external view returns (bool ok, string memory reason) {
        if (_projectId == 0 || _projectId > projectCount) return (false, "bad id");
        Project storage p = projects[_projectId];
        if (!p.isActive) return (false, "inactive");
        return (true, "");
    }

    function getProjectCore(uint _projectId)
        external
        view
        returns (
            uint id,
            address owner,
            uint goalAmount,
            uint amountRaised,
            bool isActive
        )
    {
        if (_projectId == 0 || _projectId > projectCount) {
            return (0, address(0), 0, 0, false);
        }
        Project storage p = projects[_projectId];
        return (p.id, p.owner, p.goalAmount, p.amountRaised, p.isActive);
    }

    receive() external payable {}

    function recordExpense(
        uint256 _projectId,
        uint256 _withdrawalId,
        uint256 _amount,
        string  calldata _memo,
        string  calldata _proofURI,
        address vendor,
        bytes32 payTxHash
    ) external {
        require(_projectId > 0 && _projectId <= projectCount, "bad project");
        require(_amount > 0, "amount=0");

        expenseCount++;
        expenses[expenseCount] = Expense({
            id:         expenseCount,
            projectId:  _projectId,
            withdrawalId:_withdrawalId,
            vendor:     vendor,
            amount:     _amount,
            memo:       _memo,
            proofURI:   _proofURI,
            ts:         block.timestamp,
            payTxHash:  payTxHash
        });

        emit ExpenseRecorded(
            expenseCount,
            _projectId,
            _withdrawalId,
            vendor,
            _amount,
            _memo,
            _proofURI,
            msg.sender,
            payTxHash
        );
    }
}
